<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

/**
 * Types of events from "tx_genealogy.eventTypes" in the page TSconfig
 *
 * Events of the type "other" can have a name of their own.
 *
 * @phpstan-import-type RecordType from AbstractTypeService
 */
final class EventTypeService extends AbstractTypeService
{
    public const PERSON = 'person';
    public const COUPLE = 'couple';

    /** Types for a further wedding of a couple, by the type of the main wedding in the field "marriage_type" */
    public const WEDDINGS = ['civil' => 'civil_wedding', 'church' => 'church_wedding'];

    private const LABEL_OTHER = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:event.type.other';

    /**
     * Returns the types by their key, see {@see self::readTypes()}.
     *
     * @param int $folder Folder of the person
     * @param self::PERSON|self::COUPLE $kind
     * @return array<string, RecordType>
     */
    public function getTypes(int $folder, string $kind): array
    {
        return array_map(
            static fn (array $type): array => ['gedcom' => strtoupper($type['gedcom'])] + $type,
            $this->readTypes($folder, ['eventTypes', $kind], self::LABEL_OTHER)
        );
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
}
