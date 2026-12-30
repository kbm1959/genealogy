<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Editing\RelatedRecords;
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
     * @var array<int, array<string, int|string>> New events by uid of the person
     */
    private array $events = [];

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

        $isAddressSaved = $isKept || array_intersect(Address::FIELDS, array_keys($values)) !== [];
        $row = $isAddressSaved && is_numeric($id) ? BackendUtility::getRecord($table, (int)$id) : null;
        if ($row === null) {
            return;
        }
        $old = $this->normalize($row);
        $new = $this->normalize([...$row, ...$values]);
        if (Address::hasOldCoordinates($old, $new)) {
            $values = [...$values, ...array_fill_keys(array_keys(Address::COORDINATES), '')];
        }
        if (!$isKept || !Address::isLeft($old, $new)) {
            return;
        }
        $text = Address::buildEventText($old['address'], $old['address_zip']);
        if (!$this->hasResidence((int)$id, $text, (int)$old['city'])) {
            $this->events[(int)$id] = [
                'pid' => RelatedRecords::getDataFolder((int)$row['pid']),
                'event_type' => Address::RESIDENCE,
                'event_text' => $text,
                'event_location' => $old['city'],
            ];
        }
        if (!Address::isDifferent($old, $new)) {
            // The new address is not known, and the old one is an event now.
            $values = [...$values, ...array_fill_keys(Address::FIELDS, '')];
        }
    }

    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $events = $this->events;
        $this->events = [];
        foreach ($events as $personUid => $event) {
            $id = 'NEW' . md5(self::EVENT_TABLE . $personUid);
            $nested = GeneralUtility::makeInstance(DataHandler::class);
            $nested->start([
                self::EVENT_TABLE => [$id => $event],
                self::PERSON_TABLE => [$personUid => ['events' => implode(',', [...array_column($this->findEvents($personUid), 'uid'), $id])]],
            ], [], $dataHandler->BE_USER);
            $nested->process_datamap();
        }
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

    private function hasResidence(int $personUid, string $text, int $place): bool
    {
        foreach ($this->findEvents($personUid) as $event) {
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
