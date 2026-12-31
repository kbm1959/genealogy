<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Finds the deleted records of a family tree and removes them from the database for good
 *
 * @phpstan-type Uids array<string, array<int, int>> Uids by table, the keys are the uids as well
 */
final class DeletedRecords
{
    private const CHUNK_SIZE = 1000;
    private const FILE_TABLE = OrphanFinder::FILE_TABLE;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordRelations $relations
    ) {
    }

    /**
     * @param int $deletedBefore Only records deleted (or last changed) until this time
     * @return array{tables: array<string, array{label:string, items:list<array{uid:int, title:string, time:int}>}>, number: int, stillUsed: int}
     */
    public function find(FamilyTree $tree, int $deletedBefore): array
    {
        ['uids' => $uids, 'stillUsed' => $stillUsed] = $this->findRemovable($tree, $deletedBefore);
        $tables = [];
        foreach (array_filter($uids) as $table => $tableUids) {
            $items = [];
            $rows = $this->relations->fetchRows($table, array_values($tableUids));
            $titles = $table === self::FILE_TABLE ? $this->buildFileTitles($rows) : $this->relations->buildTitles($table, $rows);
            foreach ($rows as $uid => $row) {
                $items[] = [
                    'uid' => $uid,
                    'title' => $titles[$uid],
                    'time' => (int)$row['tstamp'],
                ];
            }
            usort($items, static fn (array $left, array $right): int => strnatcasecmp($left['title'], $right['title']));
            $tables[$table] = ['label' => $this->relations->getTableLabel($table), 'items' => $items];
        }

        return ['tables' => $tables, 'number' => array_sum(array_map(count(...), $uids)), 'stillUsed' => $stillUsed];
    }

    /**
     * Removes the records together with their relations. This can not be undone. Files are not touched.
     *
     * @return int Number of removed records
     */
    public function remove(FamilyTree $tree, int $deletedBefore): int
    {
        return $this->connectionPool->getConnectionForTable(RecordRelations::PERSON)->transactional(function () use ($tree, $deletedBefore): int {
            ['uids' => $uids] = $this->findRemovable($tree, $deletedBefore);
            foreach ($this->relations->getRelations() as $relation) {
                if ($relation['mm'] !== '') {
                    $this->delete($relation['mm'], 'uid_local', $uids[$relation['table']] ?? []);
                    $this->delete($relation['mm'], 'uid_foreign', $uids[$relation['target']] ?? []);
                }
            }
            $number = 0;
            foreach ($uids as $table => $tableUids) {
                $number += $this->delete($table, 'uid', $tableUids);
                $this->delete('sys_refindex', 'recuid', $tableUids, ['tablename' => $table]);
            }

            return $number;
        });
    }

    /**
     * Records needed by any record that stays are not removable, even if that one is deleted: it could be restored.
     *
     * @return array{uids: Uids, stillUsed: int}
     */
    private function findRemovable(FamilyTree $tree, int $deletedBefore): array
    {
        $uids = [];
        foreach ($this->relations->getTables() as $table) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $found = array_map(intval(...), $queryBuilder
                ->select('uid')
                ->from($table)
                ->where(
                    $queryBuilder->expr()->eq('deleted', 1),
                    $queryBuilder->expr()->in('pid', $tree->folders),
                    $queryBuilder->expr()->lte('tstamp', $deletedBefore),
                    ...RecordRelations::buildLiveConditions($queryBuilder, $table)
                )
                ->executeQuery()
                ->fetchFirstColumn());
            $uids[$table] = array_combine($found, $found);
        }
        $numberFound = array_sum(array_map(count(...), $uids));

        $references = [];
        foreach ($this->relations->findReferences(true) as $reference) {
            if (isset($uids[$reference['target']][$reference['targetUid']])) {
                $references[] = $reference;
            }
        }
        foreach ($this->relations->findUsesInProposals() as $table => $used) {
            $uids[$table] = array_diff_key($uids[$table] ?? [], $used);
        }
        do {
            $hasChanged = false;
            foreach ($references as $reference) {
                if (!isset($uids[$reference['table']][$reference['uid']]) && isset($uids[$reference['target']][$reference['targetUid']])) {
                    unset($uids[$reference['target']][$reference['targetUid']]);
                    $hasChanged = true;
                }
            }
        } while ($hasChanged);
        $stillUsed = $numberFound - array_sum(array_map(count(...), $uids));
        $uids[self::FILE_TABLE] = $this->findFileLinks($tree, $deletedBefore, $uids[RecordRelations::PERSON]);

        return ['uids' => $uids, 'stillUsed' => $stillUsed];
    }

    /**
     * Returns the links to photos and media files of removed people, the deleted links of the others, and the posters of both.
     *
     * @param array<int, int> $people
     * @return array<int, int>
     */
    private function findFileLinks(FamilyTree $tree, int $deletedBefore, array $people): array
    {
        $links = [];
        foreach (array_chunk($people, self::CHUNK_SIZE) as $chunk) {
            $links = [...$links, ...$this->findLinks(RecordRelations::PERSON, $chunk)];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::FILE_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $deletedLinks = $queryBuilder
            ->select('link.uid')
            ->from(self::FILE_TABLE, 'link')
            ->join('link', RecordRelations::PERSON, 'person', 'person.uid = link.uid_foreign')
            ->where(
                $queryBuilder->expr()->eq('link.tablenames', $queryBuilder->createNamedParameter(RecordRelations::PERSON)),
                $queryBuilder->expr()->eq('link.deleted', 1),
                $queryBuilder->expr()->eq('link.t3ver_wsid', 0),
                $queryBuilder->expr()->lte('link.tstamp', $deletedBefore),
                $queryBuilder->expr()->eq('person.deleted', 0),
                $queryBuilder->expr()->in('person.pid', $tree->folders)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        $links = [...$links, ...array_map(intval(...), $deletedLinks)];
        foreach (array_chunk($links, self::CHUNK_SIZE) as $chunk) {
            $links = [...$links, ...$this->findLinks(self::FILE_TABLE, $chunk)];
        }

        return array_combine($links, $links);
    }

    /**
     * @param list<int> $owners
     * @return list<int>
     */
    private function findLinks(string $ownerTable, array $owners): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::FILE_TABLE);
        $queryBuilder->getRestrictions()->removeAll();

        return array_map(intval(...), $queryBuilder
            ->select('uid')
            ->from(self::FILE_TABLE)
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($ownerTable)),
                $queryBuilder->expr()->in('uid_foreign', $queryBuilder->createNamedParameter($owners, ArrayParameterType::INTEGER))
            )
            ->executeQuery()
            ->fetchFirstColumn());
    }

    /**
     * @param array<int, array<string, mixed>> $rows Links to files
     * @return array<int, string> Path and name of each file
     */
    private function buildFileTitles(array $rows): array
    {
        $files = array_map(static fn (array $row): int => (int)$row['uid_local'], $rows);
        $names = [];
        foreach (array_chunk(array_unique($files), self::CHUNK_SIZE) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file');
            $names += $queryBuilder
                ->select('uid', 'identifier')
                ->from('sys_file')
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($chunk, ArrayParameterType::INTEGER)))
                ->executeQuery()
                ->fetchAllKeyValue();
        }

        return array_map(static fn (int $file): string => (string)($names[$file] ?? ''), $files);
    }

    /**
     * @param array<int, int> $uids
     * @param array<string, string> $conditions
     */
    private function delete(string $table, string $field, array $uids, array $conditions = []): int
    {
        $number = 0;
        foreach (array_chunk($uids, self::CHUNK_SIZE) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->delete($table)->where($queryBuilder->expr()->in($field, $queryBuilder->createNamedParameter($chunk, ArrayParameterType::INTEGER)));
            foreach ($conditions as $conditionField => $value) {
                $queryBuilder->andWhere($queryBuilder->expr()->eq($conditionField, $queryBuilder->createNamedParameter($value, Connection::PARAM_STR)));
            }
            $number += $queryBuilder->executeStatement();
        }

        return $number;
    }
}
