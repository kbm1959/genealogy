<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Reads a list of types from "tx_genealogy" in the page TSconfig
 *
 * The types of the extension are in Configuration/page.tsconfig. The main folder of a family tree can add types, change
 * their label or GEDCOM value, and disable types. See Documentation/Configuration/Types.rst.
 *
 * @phpstan-type RecordType array{label:string,labels:array<string, string>,gedcom:string,isDisabled:bool}
 */
abstract class AbstractTypeService
{
    /** Languages of GEDCOM files. They do not depend on the language of the user. */
    private const FILE_LANGUAGES = ['en', 'de'];

    /** This type always exists. */
    public const OTHER = 'other';

    /**
     * Returns the types by their key, in the order of the configuration. "Other" is always the last one.
     *
     * "label" is in the current language, "labels" contains the labels by language for GEDCOM files.
     *
     * Disabled types are part of the result, because there may be records that already use them.
     *
     * @param int $folder Folder of the person
     * @param list<string> $path Keys below "tx_genealogy" in the page TSconfig
     * @param string $labelOther Reference to a language file
     * @return array<string, RecordType>
     */
    protected function readTypes(int $folder, array $path, string $labelOther): array
    {
        $configuration = BackendUtility::getPagesTSconfig($folder)['tx_genealogy.'] ?? [];
        foreach ($path as $key) {
            $configuration = $configuration[$key . '.'] ?? [];
        }

        $types = [];
        foreach (is_array($configuration) ? $configuration : [] as $key => $type) {
            $key = rtrim((string)$key, '.');
            if ($key !== '' && is_array($type)) {
                $types[$key] = [
                    ...$this->buildLabels(trim((string)($type['label'] ?? '')) ?: $key),
                    'gedcom' => trim((string)($type['gedcom'] ?? '')),
                    'isDisabled' => (bool)(int)($type['disabled'] ?? 0),
                ];
            }
        }

        $other = $types[self::OTHER] ?? [...$this->buildLabels($labelOther), 'gedcom' => ''];
        unset($types[self::OTHER]);
        $types[self::OTHER] = ['isDisabled' => false] + $other;

        return $types;
    }

    /**
     * @return array{label:string,labels:array<string, string>}
     */
    private function buildLabels(string $label): array
    {
        $translate = static fn (?string $language = null): string => str_starts_with($label, 'LLL:')
            ? (string)LocalizationUtility::translate($label, null, null, $language)
            : $label;

        return ['label' => $translate(), 'labels' => array_combine(self::FILE_LANGUAGES, array_map($translate, self::FILE_LANGUAGES))];
    }
}
