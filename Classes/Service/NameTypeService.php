<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

/**
 * Types of further names from "tx_genealogy.nameTypes" in the page TSconfig
 *
 * @phpstan-import-type RecordType from AbstractTypeService
 */
final class NameTypeService extends AbstractTypeService
{
    private const LABEL_OTHER = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:name.type.other';

    /**
     * Returns the types by their key, see {@see self::readTypes()}.
     *
     * @param int $folder Folder of the person
     * @return array<string, RecordType>
     */
    public function getTypes(int $folder): array
    {
        return $this->readTypes($folder, ['nameTypes'], self::LABEL_OTHER);
    }

    /**
     * Returns the label of a type. If the type was removed from the configuration, it is the key of the type.
     */
    public function getLabel(int $folder, string $type): string
    {
        return $this->getTypes($folder)[$type === '' ? self::OTHER : $type]['label'] ?? $type;
    }
}
