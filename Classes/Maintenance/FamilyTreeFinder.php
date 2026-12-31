<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Finds the family trees by the folders that contain genealogy records, even if the folder or the records are deleted
 */
final class FamilyTreeFinder
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordRelations $relations
    ) {
    }

    /**
     * @return array<int, FamilyTree> By uid of the main folder, deleted folders at the end
     */
    public function findAll(): array
    {
        $counts = $this->countRecords();
        $pages = $this->findPages();
        $mainFolders = [];
        foreach ($pages as $uid => $page) {
            $dataFolder = (int)$page[DataFolderTsConfigListener::FIELD];
            if ($page['deleted'] && $dataFolder > 0) {
                // There is no page TSconfig for deleted folders.
                $mainFolders[$dataFolder] = $uid;
            }
        }

        $folders = [];
        foreach (array_keys($counts) as $uid) {
            if (isset($pages[$uid]) && !$pages[$uid]['deleted']) {
                $mainFolders[$uid] = (int)(BackendUtility::getPagesTSconfig($uid)['tx_genealogy.']['mainFolder'] ?? 0) ?: $uid;
            }
            $mainFolder = $mainFolders[$uid] ?? $uid;
            $folders[$mainFolder][$mainFolder] = $mainFolder;
            $folders[$mainFolder][$uid] = $uid;
        }

        $trees = [];
        foreach ($folders as $uid => $treeFolders) {
            $trees[$uid] = new FamilyTree(
                $uid,
                (string)($pages[$uid]['title'] ?? ''),
                array_values($treeFolders),
                (bool)($pages[$uid]['deleted'] ?? true),
                array_sum(array_map(static fn (int $folder): int => $counts[$folder]['people'] ?? 0, $treeFolders)),
                array_sum(array_map(static fn (int $folder): int => $counts[$folder]['deleted'] ?? 0, $treeFolders))
            );
        }
        uasort($trees, static fn (FamilyTree $left, FamilyTree $right): int => [$left->isDeleted, $left->title, $left->uid] <=> [$right->isDeleted, $right->title, $right->uid]);

        return $trees;
    }

    /**
     * @return array<int, array{people:int, deleted:int}> By folder
     */
    private function countRecords(): array
    {
        $counts = [];
        foreach ($this->relations->getTables() as $table) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $rows = $queryBuilder
                ->select('pid', 'deleted')
                ->addSelectLiteral($queryBuilder->expr()->count('uid', 'number'))
                ->from($table)
                ->where(...RecordRelations::buildLiveConditions($queryBuilder, $table))
                ->groupBy('pid', 'deleted')
                ->executeQuery()
                ->iterateAssociative();
            foreach ($rows as $row) {
                $folder = (int)$row['pid'];
                $counts[$folder] ??= ['people' => 0, 'deleted' => 0];
                if ($row['deleted']) {
                    $counts[$folder]['deleted'] += (int)$row['number'];
                } elseif ($table === DataFolderTsConfigListener::PERSON_TABLE) {
                    $counts[$folder]['people'] += (int)$row['number'];
                }
            }
        }

        return $counts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function findPages(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder
            ->select('uid', 'title', 'deleted', DataFolderTsConfigListener::FIELD)
            ->from('pages')
            ->where($queryBuilder->expr()->eq('t3ver_wsid', 0))
            ->executeQuery()
            ->fetchAllAssociativeIndexed();
    }
}
