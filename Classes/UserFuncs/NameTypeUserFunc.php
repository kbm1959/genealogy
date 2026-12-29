<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use KBM\Genealogy\Service\NameTypeService;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Types and titles of further names in the backend
 */
final class NameTypeUserFunc
{
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';

    /**
     * Adds the types of further names to the select box, see NameTypeService.
     *
     * @param array<string, mixed> $params
     */
    public function addItems(array &$params): void
    {
        $current = $this->readFirstValue($params['row']['name_type'] ?? '');
        $types = $this->getNameTypeService()->getTypes($this->findFolder($params));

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
     * Example: "Also known as: Johann Muster"
     *
     * @param array<string, mixed> $params
     */
    public function buildRecordTitle(array &$params): void
    {
        $row = $params['row'] ?? [];
        if (!array_key_exists('given_names', $row) && (int)($row['uid'] ?? 0) > 0) {
            $row = BackendUtility::getRecord($params['table'], (int)$row['uid']) ?? $row;
        }

        $type = $this->readFirstValue($row['name_type'] ?? '');
        $name = trim(trim((string)($row['given_names'] ?? '')) . ' ' . trim((string)($row['surname'] ?? '')));
        $label = $type === '' ? '' : $this->getNameTypeService()->getLabel((int)($row['pid'] ?? 0), $type);

        $params['title'] = implode(': ', array_filter([$label, $name], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Returns the folder of the person whose form is open, or the folder of the name if there is no such form.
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
     * Select fields have a list of values in the form and a single value in the database.
     */
    private function readFirstValue(mixed $value): string
    {
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        return is_scalar($value) ? (string)$value : '';
    }

    private function getNameTypeService(): NameTypeService
    {
        return GeneralUtility::makeInstance(NameTypeService::class);
    }
}
