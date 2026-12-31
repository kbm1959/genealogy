<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

/**
 * The main folder of a family tree with its data folder and subfolders
 */
final readonly class FamilyTree
{
    /**
     * @param list<int> $folders All folders with records of the tree, including the main folder
     * @param bool $isDeleted Whether the main folder itself is deleted
     */
    public function __construct(
        public int $uid,
        public string $title,
        public array $folders,
        public bool $isDeleted,
        public int $livePeople,
        public int $deletedRecords
    ) {
    }
}
