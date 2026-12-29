<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Reads the types of events from "tx_genealogy.eventTypes" in the page TSconfig
 *
 * The types of the extension are in Configuration/page.tsconfig. The main folder of a family tree can add types, change
 * their label or GEDCOM tag, and disable types. See README.md.
 *
 * @phpstan-type EventType array{label:string,gedcom:string,isDisabled:bool}
 */
final class EventTypeService
{
    public const PERSON = 'person';
    public const COUPLE = 'couple';

    /** This type always exists. Its events can have a name of their own. */
    public const OTHER = 'other';

    private const LABEL_OTHER = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:event.type.other';

    /**
     * Returns the types by their key, in the order of the configuration. "Other" is always the last one.
     *
     * Disabled types are part of the result, because there may be events that already use them.
     *
     * @param int $folder Folder of the person
     * @param self::PERSON|self::COUPLE $kind
     * @return array<string, EventType>
     */
    public function getTypes(int $folder, string $kind): array
    {
        $configuration = BackendUtility::getPagesTSconfig($folder)['tx_genealogy.']['eventTypes.'][$kind . '.'] ?? [];

        $types = [];
        foreach (is_array($configuration) ? $configuration : [] as $key => $type) {
            $key = rtrim((string)$key, '.');
            if ($key !== '' && is_array($type)) {
                $types[$key] = [
                    'label' => $this->translate(trim((string)($type['label'] ?? ''))) ?: $key,
                    'gedcom' => strtoupper(trim((string)($type['gedcom'] ?? ''))),
                    'isDisabled' => (bool)(int)($type['disabled'] ?? 0),
                ];
            }
        }

        $other = $types[self::OTHER] ?? ['label' => $this->translate(self::LABEL_OTHER), 'gedcom' => ''];
        unset($types[self::OTHER]);
        $types[self::OTHER] = ['isDisabled' => false] + $other;

        return $types;
    }

    /**
     * Returns the label of a type. If the type was removed from the configuration, it is the key of the type.
     *
     * @param self::PERSON|self::COUPLE $kind
     */
    public function getLabel(int $folder, string $kind, string $type): string
    {
        $types = $this->getTypes($folder, $kind);

        return $types[$type === '' ? self::OTHER : $type]['label'] ?? $type;
    }

    private function translate(string $label): string
    {
        return str_starts_with($label, 'LLL:') ? (string)LocalizationUtility::translate($label) : $label;
    }
}
