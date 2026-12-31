<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use KBM\Genealogy\Service\EventTypeService;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Types and titles of events in the backend
 */
final class EventTypeUserFunc
{
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';
    private const MARRIAGE_TABLE = 'tx_genealogy_domain_model_marriage';
    private const LOCATION_TABLE = 'tx_genealogy_domain_model_location';

    /**
     * Adds the types of events to the select box, see EventTypeService.
     *
     * @param array<string, mixed> $params
     */
    public function addItems(array &$params): void
    {
        $row = $params['row'];
        $current = $this->readFirstValue($row['event_type'] ?? '');
        $isCouple = ($params['inlineParentTableName'] ?? '') === self::MARRIAGE_TABLE || $this->belongsToMarriage($row);
        $types = $this->getEventTypeService()->getTypes(
            $this->findFolder($params),
            $isCouple ? EventTypeService::COUPLE : EventTypeService::PERSON
        );

        foreach ($types as $key => $type) {
            if (!$type['isDisabled'] || (string)$key === $current) {
                $params['items'][] = ['label' => $type['label'], 'value' => (string)$key];
            }
        }
        if ($current !== '' && !isset($types[$current])) {
            // The type was removed from the configuration. Without this item, saving the form would change the type.
            $params['items'][] = ['label' => $current, 'value' => $current];
        }
    }

    /**
     * Example: "Profession: Teacher, 1920 – 1935, Trier"
     *
     * @param array<string, mixed> $params
     */
    public function buildRecordTitle(array &$params): void
    {
        $row = $params['row'] ?? [];
        if (!array_key_exists('event_text', $row) && (int)($row['uid'] ?? 0) > 0) {
            $row = BackendUtility::getRecord($params['table'], (int)$row['uid']) ?? $row;
        }

        $type = $this->readFirstValue($row['event_type'] ?? '');
        if ($type === '') {
            // New event
            $params['title'] = '';
            return;
        }

        $name = $type === EventTypeService::OTHER ? trim((string)($row['event_name'] ?? '')) : '';
        $label = $name !== '' ? $name : $this->getEventTypeService()->getLabel(
            (int)($row['pid'] ?? 0),
            $this->belongsToMarriage($row) ? EventTypeService::COUPLE : EventTypeService::PERSON,
            $type
        );
        $years = array_unique(array_filter([(int)($row['event_year'] ?? 0), (int)($row['event_year_two'] ?? 0)]));
        $details = array_filter(
            [trim((string)($row['event_text'] ?? '')), implode(' – ', $years), $this->findCity($row['event_location'] ?? '')],
            static fn (string $part): bool => $part !== ''
        );

        $params['title'] = $label . ($details === [] ? '' : ': ' . implode(', ', $details));
    }

    /**
     * Title in the list module, which shows the events of all people.
     *
     * Example: "Muster, Anna (01.02.1803) – Profession: Teacher, 1920 – 1935, Trier"
     *
     * @param array<string, mixed> $params
     */
    public function buildListTitle(array &$params): void
    {
        $this->buildRecordTitle($params);
        $uid = (int)($params['row']['uid'] ?? 0);
        $owner = $uid > 0 ? $this->findOwner(BackendUtility::getRecord($params['table'], $uid, 'person,marriage') ?? []) : '';
        $params['title'] = implode(' – ', array_filter([$owner, $params['title']], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Title in the form of a person or marriage. The form expects HTML.
     *
     * @param array<string, mixed> $params
     */
    public function buildInlineTitle(array &$params): void
    {
        $this->buildRecordTitle($params);
        $params['title'] = htmlspecialchars($params['title']);
    }

    /**
     * Returns the names of the person or couple an event belongs to.
     *
     * @param array<string, mixed> $row
     */
    private function findOwner(array $row): string
    {
        $people = [(int)($row['person'] ?? 0)];
        if ((int)($row['marriage'] ?? 0) > 0) {
            $marriage = BackendUtility::getRecord(self::MARRIAGE_TABLE, (int)$row['marriage'], 'self,spouse') ?? [];
            $people = [(int)($marriage['self'] ?? 0), (int)($marriage['spouse'] ?? 0)];
        }
        $names = array_map(
            static fn (int $uid): string => $uid > 0 ? (string)(BackendUtility::getRecord(self::PERSON_TABLE, $uid, 'label_name')['label_name'] ?? '') : '',
            $people
        );
        if (count($names) > 1) {
            // Without the birth dates, which are at the end, the title of a couple is short enough for the list.
            $names = preg_replace('/\s*(\([^()]*\)|- [\dx.]+)$/', '', $names);
        }

        return implode(' / ', array_filter($names, static fn (string $name): bool => $name !== ''));
    }

    /**
     * Returns the folder of the person whose form is open, or the folder of the event if there is no such form.
     *
     * @param array<string, mixed> $params
     */
    private function findFolder(array $params): int
    {
        if (($params['inlineTopMostParentTableName'] ?? '') === self::PERSON_TABLE) {
            $personUid = (int)($params['inlineTopMostParentUid'] ?? 0);
            $folder = $personUid > 0 ? (int)(BackendUtility::getRecord(self::PERSON_TABLE, $personUid, 'pid')['pid'] ?? 0) : 0;
            if ($folder > 0) {
                return $folder;
            }
        }

        return (int)($params['effectivePid'] ?? $params['row']['pid'] ?? 0);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function belongsToMarriage(array $row): bool
    {
        return (int)$this->readFirstValue($row['marriage'] ?? '') > 0;
    }

    private function findCity(mixed $location): string
    {
        // The form has a list of related records here, the database a uid.
        $uid = is_array($location) ? (int)($location[0]['uid'] ?? 0) : (int)$location;

        return $uid > 0 ? trim((string)(BackendUtility::getRecord(self::LOCATION_TABLE, $uid, 'city')['city'] ?? '')) : '';
    }

    /**
     * Select fields have a list of values in the form and a single value in the database.
     */
    private function readFirstValue(mixed $value): string
    {
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        return is_scalar($value) ? (string)$value : '';
    }

    private function getEventTypeService(): EventTypeService
    {
        return GeneralUtility::makeInstance(EventTypeService::class);
    }
}
