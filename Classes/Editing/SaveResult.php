<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

/**
 * Result of saving a change
 */
final readonly class SaveResult
{
    /**
     * @param list<string> $errors
     * @param int $personUid The changed or created person, 0 if a person could not be created
     */
    public function __construct(
        public array $errors,
        public int $personUid = 0
    ) {
    }
}
