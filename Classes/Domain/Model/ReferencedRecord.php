<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

/**
 * Records that can have a source with a further explanation: surnames, given names and places
 *
 * The website shows it on a page of its own, see {@see \KBM\Genealogy\Controller\ReferenceController}.
 */
interface ReferencedRecord extends CommentedRecord
{
    /**
     * Returns the type for the address of this page, see {@see \KBM\Genealogy\Controller\ReferenceController::TYPES}.
     */
    public function getReferenceType(): string;

    /**
     * Returns the name that is explained.
     */
    public function getReferenceName(): string;

    /**
     * Returns null if there is no source, or if it is hidden or deleted.
     */
    public function getReferenceSource(): ?Source;
}
