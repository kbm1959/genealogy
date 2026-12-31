<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\EventTypeService;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Hook of DataHandler for the address of a person
 *
 * The form has a check box to keep the old address as an event when a person moves. It is no column of the table.
 */
final class AddressHook
{
    /** Field of the form with the check box, see {@see Form\Element\AddressElement} */
    public const OPTION = 'address_options';

    private const PERSON_TABLE = RelatedRecords::TABLE_PREFIX . 'person';
    private const EVENT_TABLE = RelatedRecords::TABLE_PREFIX . 'event';

    /**
     * @var array<int|string, list<array<string, string>>> Former addresses by uid of the person, or the placeholder of a new one
     */
    private array $addresses = [];

    /**
     * @param array<string, mixed> $values
     */
    public function processDatamap_preProcessFieldArray(array &$values, string $table, string|int $id): void
    {
        if ($table !== self::PERSON_TABLE) {
            return;
        }
        $isKept = (string)($values[self::OPTION] ?? '') === '1';
        unset($values[self::OPTION]);
        foreach (array_keys(Address::COORDINATES) as $field) {
            if (is_string($values[$field] ?? null)) {
                $values[$field] = Address::normalizeCoordinate($values[$field]);
            }
        }

        $isAddressSaved = $isKept || array_intersect([...Address::FIELDS, 'address_in_use'], array_keys($values)) !== [];
        // New records do not have a uid yet.
        $row = is_numeric($id) ? BackendUtility::getRecord($table, (int)$id) : ['pid' => $values['pid'] ?? 0];
        if (!$isAddressSaved || $row === null) {
            return;
        }
        $old = $this->normalize($row);
        $new = $this->normalize([...$row, ...$values]);
        if (Address::hasOldCoordinates($old, $new)) {
            $values = [...$values, ...array_fill_keys(array_keys(Address::COORDINATES), '')];
        }
        $addresses = Address::findFormer($old, $new, $isKept);
        if ($addresses === [] || !$this->hasResidenceType((int)$row['pid'])) {
            return;
        }
        $this->addresses[$id] = $addresses;
        if (Address::isOutOfUse($new)) {
            $values = [...$values, ...array_fill_keys(Address::FIELDS, '')];
        }
    }

    /**
     * Adds the events after everything else is saved, so the form may contain the same residence.
     */
    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $people = $this->addresses;
        $this->addresses = [];
        foreach ($people as $id => $addresses) {
            $personUid = (int)($dataHandler->substNEWwithIDs[$id] ?? $id);
            $person = $personUid > 0 ? BackendUtility::getRecord(self::PERSON_TABLE, $personUid) : null;
            if ($person === null) {
                continue;
            }
            $known = $this->findEvents($personUid);
            $events = [];
            foreach ($addresses as $number => $address) {
                $text = Address::buildEventText($address['address'], $address['address_zip']);
                if (!$this->hasResidence($known, $text, (int)$address['city'])) {
                    $events['NEW' . md5(self::EVENT_TABLE . $personUid . '-' . $number)] = [
                        'pid' => RelatedRecords::getDataFolder((int)$person['pid']),
                        'event_type' => Address::RESIDENCE,
                        'event_text' => $text,
                        'event_location' => $address['city'],
                    ];
                }
            }
            if ($events === []) {
                continue;
            }
            $nested = GeneralUtility::makeInstance(DataHandler::class);
            $nested->start([
                self::EVENT_TABLE => $events,
                self::PERSON_TABLE => [$personUid => ['events' => implode(',', [...array_column($known, 'uid'), ...array_keys($events)])]],
            ], [], $dataHandler->BE_USER);
            $nested->process_datamap();
        }
    }

    /**
     * @param int $pid Folder, or a negative uid: the new person follows this one
     */
    private function hasResidenceType(int $pid): bool
    {
        $folder = $pid < 0 ? (int)(BackendUtility::getRecord(self::PERSON_TABLE, -$pid)['pid'] ?? 0) : $pid;
        $type = GeneralUtility::makeInstance(EventTypeService::class)->getTypes($folder, EventTypeService::PERSON)[Address::RESIDENCE] ?? null;

        return $type !== null && !$type['isDisabled'];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    private function normalize(array $row): array
    {
        $values = [];
        foreach ([...Address::FIELDS, 'address_in_use'] as $field) {
            $value = $row[$field] ?? '';
            $values[$field] = is_scalar($value) ? trim(str_replace("\r\n", "\n", (string)$value)) : '';
        }
        // The form sends the name of the table and the uid.
        $values['city'] = preg_match('/([1-9]\d*)$/', $values['city'], $matches) === 1 ? $matches[1] : '';

        return $values;
    }

    /**
     * @param list<array<string, mixed>> $events
     */
    private function hasResidence(array $events, string $text, int $place): bool
    {
        foreach ($events as $event) {
            if ($event['event_type'] === Address::RESIDENCE && trim((string)$event['event_text']) === $text && (int)$event['event_location'] === $place) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findEvents(int $personUid): array
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable(self::EVENT_TABLE)
            ->select(['uid', 'event_type', 'event_text', 'event_location'], self::EVENT_TABLE, ['person' => $personUid, 'deleted' => 0, 't3ver_wsid' => 0], [], ['sorting' => 'ASC', 'uid' => 'ASC'])
            ->fetchAllAssociative();
    }
}
