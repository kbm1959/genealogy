<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Another name of a person besides the name at birth, the married name and the nickname, e.g. the name of a farm
 */
class FurtherName extends AbstractEntity
{
    protected string $nameType = '';
    protected string $givenNames = '';
    protected string $surname = '';
    protected string $comment = '';

    /** Runtime-only label of the type, see NameTypeService */
    protected string $typeLabel = '';

    public function getNameType(): string
    {
        return $this->nameType;
    }

    public function getTypeLabel(): string
    {
        return $this->typeLabel;
    }

    public function setTypeLabel(string $typeLabel): void
    {
        $this->typeLabel = $typeLabel;
    }

    public function getGivenNames(): string
    {
        return $this->givenNames;
    }

    public function getSurname(): string
    {
        return $this->surname;
    }

    public function getFullName(): string
    {
        return trim(trim($this->givenNames) . ' ' . trim($this->surname));
    }

    public function getComment(): string
    {
        return $this->comment;
    }
}
