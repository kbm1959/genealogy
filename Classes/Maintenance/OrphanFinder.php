<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Finds records of a family tree that nobody needs or that have lost their connection. Nothing is changed.
 *
 * @phpstan-import-type Reference from RecordRelations
 * @phpstan-type Item array{table:string, uid:int, title:string, info:string}
 */
final class OrphanFinder
{
    public const FILE_TABLE = 'sys_file_reference';

    /** Fields of the person without any information about them if there is no name and no relative */
    private const IGNORED_FIELDS = ['label_name', 'tstamp', 'gender', 'address_in_use', 'deceased', 'address_options'];
    private const IGNORED_TYPES = ['number', 'select', 'inline', 'passthrough', 'none', 'user'];
    private const LABEL_INCOMPLETE = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_maintenance.xlf:orphans.incomplete';
    private const MAX_GROUPS = 100;
    private const MAX_GROUP_SIZE = 10;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordRelations $relations
    ) {
    }

    /**
     * @return array{
     *     empty: list<Item>,
     *     ownerless: list<Item>,
     *     unused: array<string, array{label:string, items:list<Item>}>,
     *     broken: list<Item>,
     *     groups: list<array{people:list<Item>, more:int}>,
     *     moreGroups: int
     * }
     */
    public function find(FamilyTree $tree): array
    {
        $live = [];
        foreach ($this->relations->getTables() as $table) {
            $live[$table] = $this->relations->findLiveRecords($table);
        }
        $folders = array_flip($tree->folders);

        $isUsed = $this->relations->findUsesInProposals();
        $hasOwner = $isConnected = $connections = $couples = $broken = [];
        foreach ($this->relations->findReferences() as $reference) {
            ['table' => $table, 'uid' => $uid, 'field' => $field, 'target' => $target, 'targetUid' => $targetUid] = $reference;
            $isUsed[$target][$targetUid] = true;
            if (!isset($live[$target][$targetUid])) {
                if (isset($folders[$reference['pid']], $live[$table][$uid])) {
                    $broken[] = $reference;
                }
                continue;
            }
            if (in_array($field, RecordRelations::OWNERS[$table] ?? [], true)) {
                $hasOwner[$table][$uid] = true;
            }
            if ($table === RecordRelations::PERSON) {
                $isConnected[$uid][$target] = true;
                if ($target === RecordRelations::PERSON) {
                    $connections[] = [$uid, $targetUid];
                }
            } elseif ($target === RecordRelations::PERSON && in_array($table, [RecordRelations::MARRIAGE, RecordRelations::FURTHER_RELATION], true)) {
                $couples[$table][$uid][] = $targetUid;
            }
        }
        $isIncomplete = [];
        foreach ($couples as $table => $couplesOfTable) {
            foreach ($couplesOfTable as $uid => $couple) {
                if (count($couple) === 2) {
                    $connections[] = $couple;
                } elseif (isset($folders[$live[$table][$uid] ?? 0])) {
                    $isIncomplete[$table][$uid] = $uid;
                }
            }
        }

        $people = array_keys(array_intersect_key(
            $live[RecordRelations::PERSON],
            array_filter($live[RecordRelations::PERSON], static fn (int $folder): bool => isset($folders[$folder]))
        ));
        $empty = $this->findEmptyPeople($people, $isUsed[RecordRelations::PERSON] ?? [], $isConnected);
        ['groups' => $groups, 'moreGroups' => $moreGroups] = $this->findSeparateGroups(array_values(array_diff($people, array_keys($empty))), $connections);

        $ownerless = [];
        foreach (array_keys(RecordRelations::OWNERS) as $table) {
            $uids = array_keys(array_filter(
                $live[$table],
                static fn (int $folder, int $uid): bool => isset($folders[$folder]) && !isset($hasOwner[$table][$uid]),
                ARRAY_FILTER_USE_BOTH
            ));
            array_push($ownerless, ...$this->buildItems($table, $uids, $this->relations->getTableLabel($table)));
        }
        array_push($ownerless, ...$this->findFileLinksWithoutPerson($tree, $live[RecordRelations::PERSON]));

        $unused = [];
        foreach (RecordRelations::SHARED_TABLES as $table) {
            $uids = array_keys(array_filter(
                $live[$table],
                static fn (int $folder, int $uid): bool => isset($folders[$folder]) && !isset($isUsed[$table][$uid]),
                ARRAY_FILTER_USE_BOTH
            ));
            if ($uids !== []) {
                $unused[$table] = ['label' => $this->relations->getTableLabel($table), 'items' => $this->buildItems($table, $uids)];
            }
        }

        $brokenItems = $this->describeBrokenReferences($broken, $ownerless);
        foreach ($isIncomplete as $table => $uids) {
            $uids = array_diff($uids, array_column(array_filter($brokenItems, static fn (array $item): bool => $item['table'] === $table), 'uid'));
            array_push($brokenItems, ...$this->buildItems($table, array_values($uids), $GLOBALS['LANG']->sL(self::LABEL_INCOMPLETE)));
        }

        return [
            'empty' => array_values($empty),
            'ownerless' => $ownerless,
            'unused' => $unused,
            'broken' => $brokenItems,
            'groups' => $groups,
            'moreGroups' => $moreGroups,
        ];
    }

    /**
     * Returns the records of a report that may be deleted.
     *
     * @return array<string, array<int, true>> By table and uid
     */
    public function findDeletable(FamilyTree $tree): array
    {
        $report = $this->find($tree);
        $deletable = [];
        foreach ([...$report['empty'], ...$report['ownerless'], ...array_merge(...array_values(array_column($report['unused'], 'items')))] as $item) {
            $deletable[$item['table']][$item['uid']] = true;
        }

        return $deletable;
    }

    /**
     * Returns people without name, relatives, files and texts. Dates are mentioned, because they are no reason to keep such a record.
     *
     * @param list<int> $people
     * @param array<int, true> $isUsed
     * @param array<int, array<string, true>> $isConnected
     * @return array<int, Item> By uid
     */
    private function findEmptyPeople(array $people, array $isUsed, array $isConnected): array
    {
        $candidates = array_values(array_filter($people, static fn (int $uid): bool => !isset($isUsed[$uid]) && !isset($isConnected[$uid])));
        $items = [];
        foreach ($this->relations->fetchRows(RecordRelations::PERSON, $candidates) as $uid => $row) {
            $info = [];
            foreach ($GLOBALS['TCA'][RecordRelations::PERSON]['columns'] as $field => $column) {
                $value = trim((string)($row[$field] ?? ''));
                if ($value === '' || $value === '0' || in_array($field, self::IGNORED_FIELDS, true) || str_starts_with($field, 'l10n_') || $field === 'sys_language_uid') {
                    continue;
                }
                if (!in_array($column['config']['type'], self::IGNORED_TYPES, true)) {
                    continue 2;
                }
                if ($column['config']['type'] === 'number') {
                    $info[] = $this->relations->getFieldLabel(RecordRelations::PERSON, $field) . ': ' . $value;
                }
            }
            $items[$uid] = $this->buildItem(RecordRelations::PERSON, $uid, (string)$row['label_name'], implode(', ', $info));
        }

        return $items;
    }

    /**
     * Returns the people without a connection to the biggest group.
     *
     * @param list<int> $people
     * @param list<array{int, int}> $connections
     * @return array{groups: list<array{people:list<Item>, more:int}>, moreGroups: int}
     */
    private function findSeparateGroups(array $people, array $connections): array
    {
        $neighbours = [];
        foreach ($connections as [$left, $right]) {
            $neighbours[$left][] = $right;
            $neighbours[$right][] = $left;
        }

        $groups = $isVisited = [];
        foreach ($people as $start) {
            if (isset($isVisited[$start])) {
                continue;
            }
            $group = [$start];
            $isVisited[$start] = true;
            // The group grows during the loop.
            for ($index = 0; $index < count($group); $index++) {
                foreach ($neighbours[$group[$index]] ?? [] as $neighbour) {
                    if (!isset($isVisited[$neighbour])) {
                        $isVisited[$neighbour] = true;
                        $group[] = $neighbour;
                    }
                }
            }
            $groups[] = $group;
        }
        usort($groups, static fn (array $left, array $right): int => count($right) <=> count($left));
        $groups = array_slice($groups, 1);

        return [
            'groups' => array_map(
                fn (array $group): array => [
                    'people' => $this->buildItems(RecordRelations::PERSON, array_slice($group, 0, self::MAX_GROUP_SIZE)),
                    'more' => max(0, count($group) - self::MAX_GROUP_SIZE),
                ],
                array_slice($groups, 0, self::MAX_GROUPS)
            ),
            'moreGroups' => max(0, count($groups) - self::MAX_GROUPS),
        ];
    }

    /**
     * Returns the links to photos and media files whose person does not exist any more. The files stay.
     *
     * @param array<int, int> $livePeople
     * @return list<Item>
     */
    private function findFileLinksWithoutPerson(FamilyTree $tree, array $livePeople): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::FILE_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('link.uid', 'link.pid', 'link.uid_foreign', 'person.pid AS folder', 'person.deleted AS is_deleted', 'person.uid AS person', 'file.identifier')
            ->from(self::FILE_TABLE, 'link')
            ->leftJoin('link', DataFolderTsConfigListener::PERSON_TABLE, 'person', 'person.uid = link.uid_foreign')
            ->leftJoin('link', 'sys_file', 'file', 'file.uid = link.uid_local')
            ->where(
                $queryBuilder->expr()->eq('link.tablenames', $queryBuilder->createNamedParameter(DataFolderTsConfigListener::PERSON_TABLE)),
                $queryBuilder->expr()->eq('link.deleted', 0),
                $queryBuilder->expr()->eq('link.t3ver_wsid', 0),
                $queryBuilder->expr()->or('person.uid IS NULL', $queryBuilder->expr()->eq('person.deleted', 1))
            )
            ->orderBy('link.uid')
            ->executeQuery()
            ->iterateAssociative();
        $items = [];
        foreach ($rows as $row) {
            if (!isset($livePeople[(int)$row['uid_foreign']]) && in_array((int)($row['folder'] ?? $row['pid']), $tree->folders, true)) {
                $items[] = $this->buildItem(self::FILE_TABLE, (int)$row['uid'], (string)$row['identifier'], $this->relations->getTableLabel(self::FILE_TABLE));
            }
        }

        return $items;
    }

    /**
     * @param list<Reference> $references
     * @param list<Item> $ownerless They are already part of the report
     * @return list<Item> The record with the broken reference
     */
    private function describeBrokenReferences(array $references, array $ownerless): array
    {
        $isListed = [];
        foreach ($ownerless as $item) {
            $isListed[$item['table']][$item['uid']] = true;
        }
        $uids = [];
        foreach ($references as $reference) {
            $uids[$reference['table']][$reference['uid']] = $reference['uid'];
        }
        $titles = [];
        foreach ($uids as $table => $tableUids) {
            $titles[$table] = $this->relations->findTitles($table, array_values($tableUids));
        }

        $items = [];
        foreach ($references as $reference) {
            if (!isset($isListed[$reference['table']][$reference['uid']])) {
                $items[] = $this->buildItem(
                    $reference['table'],
                    $reference['uid'],
                    $titles[$reference['table']][$reference['uid']] ?? '',
                    sprintf(
                        '%s: %s #%d',
                        $this->relations->getFieldLabel($reference['table'], $reference['field']),
                        $this->relations->getTableLabel($reference['target']),
                        $reference['targetUid']
                    )
                );
            }
        }

        return $items;
    }

    /**
     * @param list<int> $uids
     * @return list<Item>
     */
    private function buildItems(string $table, array $uids, string $info = ''): array
    {
        $items = [];
        foreach ($this->relations->findTitles($table, $uids) as $uid => $title) {
            $items[] = $this->buildItem($table, $uid, $title, $info);
        }

        return $items;
    }

    /**
     * @return Item
     */
    private function buildItem(string $table, int $uid, string $title, string $info = ''): array
    {
        return ['table' => $table, 'uid' => $uid, 'title' => $title, 'info' => $info];
    }
}
