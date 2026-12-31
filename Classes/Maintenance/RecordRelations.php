<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Editing\ChangeRequestStatus;
use KBM\Genealogy\Editing\EditableFields;
use KBM\Genealogy\Editing\RelatedRecords;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Knows all relations between the genealogy tables, read from the TCA
 *
 * @phpstan-type Relation array{table:string, field:string, target:string, mm:string}
 * @phpstan-type Reference array{table:string, uid:int, pid:int, field:string, target:string, targetUid:int}
 */
final class RecordRelations
{
    public const PERSON = RelatedRecords::TABLE_PREFIX . 'person';
    public const MARRIAGE = RelatedRecords::TABLE_PREFIX . 'marriage';
    public const FURTHER_RELATION = RelatedRecords::TABLE_PREFIX . 'furtherrelation';

    /** Tables whose records are used by many people */
    public const SHARED_TABLES = [
        RelatedRecords::TABLE_PREFIX . 'surnames',
        RelatedRecords::TABLE_PREFIX . 'givennames',
        RelatedRecords::TABLE_PREFIX . 'location',
        RelatedRecords::TABLE_PREFIX . 'profession',
        RelatedRecords::TABLE_PREFIX . 'source',
        RelatedRecords::TABLE_PREFIX . 'titles',
        RelatedRecords::TABLE_PREFIX . 'namesuffixes',
        RelatedRecords::TABLE_PREFIX . 'denomination',
    ];

    /** Records that belong to a person or a couple, and the fields with their owners. One of them is enough. */
    public const OWNERS = [
        self::MARRIAGE => ['self', 'spouse'],
        self::FURTHER_RELATION => ['rself', 'relation'],
        RelatedRecords::TABLE_PREFIX . 'event' => ['person', 'marriage'],
        RelatedRecords::TABLE_PREFIX . 'furthername' => ['person'],
        RelatedRecords::TABLE_PREFIX . 'sourcedetail' => ['person', 'marriage'],
    ];

    private const CHUNK_SIZE = 1000;

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @return list<string>
     */
    public function getTables(): array
    {
        return array_values(array_filter(
            array_keys($GLOBALS['TCA']),
            static fn (string $table): bool => str_starts_with($table, RelatedRecords::TABLE_PREFIX)
        ));
    }

    /**
     * @return list<Relation> The field contains uids of the target table. With "mm", they are in this table instead.
     */
    public function getRelations(): array
    {
        $tables = $this->getTables();
        $relations = [];
        foreach ($tables as $table) {
            foreach ($GLOBALS['TCA'][$table]['columns'] as $field => $column) {
                $config = $column['config'];
                if ($config['type'] === 'group' && in_array($config['allowed'] ?? '', $tables, true)) {
                    $relations[$table . '.' . $field] = ['table' => $table, 'field' => $field, 'target' => $config['allowed'], 'mm' => $config['MM'] ?? ''];
                } elseif ($config['type'] === 'inline' && in_array($config['foreign_table'], $tables, true)) {
                    // The child contains the uid of its owner.
                    $relations[$config['foreign_table'] . '.' . $config['foreign_field']] ??= [
                        'table' => $config['foreign_table'],
                        'field' => $config['foreign_field'],
                        'target' => $table,
                        'mm' => '',
                    ];
                }
            }
        }

        return array_values($relations);
    }

    /**
     * Returns all references of records that are not deleted. The targets may be deleted or missing.
     *
     * @param bool $withDeleted Whether the references of deleted records are needed, too
     * @return \Generator<Reference>
     */
    public function findReferences(bool $withDeleted = false): \Generator
    {
        $fields = [];
        foreach ($this->getRelations() as $relation) {
            if ($relation['mm'] === '') {
                $fields[$relation['table']][$relation['field']] = $relation['target'];
                continue;
            }
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($relation['table']);
            $queryBuilder->getRestrictions()->removeAll();
            $rows = $queryBuilder
                ->select('record.uid', 'record.pid', 'mm.uid_foreign')
                ->from($relation['table'], 'record')
                ->join('record', $relation['mm'], 'mm', 'mm.uid_local = record.uid')
                ->where($queryBuilder->expr()->in('record.deleted', $withDeleted ? [0, 1] : [0]))
                ->executeQuery()
                ->iterateAssociative();
            foreach ($rows as $row) {
                yield [
                    'table' => $relation['table'],
                    'uid' => (int)$row['uid'],
                    'pid' => (int)$row['pid'],
                    'field' => $relation['field'],
                    'target' => $relation['target'],
                    'targetUid' => (int)$row['uid_foreign'],
                ];
            }
        }

        foreach ($fields as $table => $targets) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $rows = $queryBuilder
                ->select('uid', 'pid', ...array_keys($targets))
                ->from($table)
                ->where($queryBuilder->expr()->in('deleted', $withDeleted ? [0, 1] : [0]))
                ->executeQuery()
                ->iterateAssociative();
            foreach ($rows as $row) {
                foreach ($targets as $field => $target) {
                    foreach (self::parseUids($row[$field]) as $targetUid) {
                        yield ['table' => $table, 'uid' => (int)$row['uid'], 'pid' => (int)$row['pid'], 'field' => $field, 'target' => $target, 'targetUid' => $targetUid];
                    }
                }
            }
        }
    }

    /**
     * @return array<int, int> The first given name of each person
     */
    public function findFirstNames(): array
    {
        $table = $GLOBALS['TCA'][self::PERSON]['columns']['first_name']['config']['MM'];
        $rows = $this->connectionPool->getConnectionForTable($table)
            ->select(['uid_local', 'uid_foreign'], $table, [], [], ['uid_local' => 'ASC', 'sorting' => 'ASC'])
            ->iterateAssociative();
        $names = [];
        foreach ($rows as $row) {
            $names[(int)$row['uid_local']] ??= (int)$row['uid_foreign'];
        }

        return $names;
    }

    /**
     * Returns the records that open proposals of the website refer to. They must not disappear.
     *
     * @return array<string, array<int, true>> By table and uid
     */
    public function findUsesInProposals(): array
    {
        $rows = $this->connectionPool->getConnectionForTable('tx_genealogy_changerequest')
            ->select(['changes'], 'tx_genealogy_changerequest', ['status' => ChangeRequestStatus::Open->value])
            ->iterateAssociative();
        $uses = [];
        foreach ($rows as $row) {
            foreach ((array)json_decode((string)$row['changes'], true) as $field => $change) {
                $reference = EditableFields::getReference((string)$field);
                if ($reference === null || !is_string($change['new'] ?? null)) {
                    continue;
                }
                foreach (RelatedRecords::split($change['new']) as $part) {
                    $uses[RelatedRecords::TABLE_PREFIX . $reference['table']][RelatedRecords::getUid($part)] = true;
                }
            }
        }

        return $uses;
    }

    /**
     * Returns the uids of all records that are not deleted, with their folder. Translations and versions are not part of the result.
     *
     * @return array<int, int>
     */
    public function findLiveRecords(string $table): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();

        return array_map(intval(...), $queryBuilder
            ->select('uid', 'pid')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                ...self::buildLiveConditions($queryBuilder, $table),
                ...isset($GLOBALS['TCA'][$table]['ctrl']['languageField']) ? [$queryBuilder->expr()->lte('sys_language_uid', 0)] : []
            )
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllKeyValue());
    }

    /**
     * @param list<int> $uids
     * @return array<int, array<string, mixed>> By uid, also deleted records
     */
    public function fetchRows(string $table, array $uids): array
    {
        $rows = [];
        foreach (array_chunk($uids, self::CHUNK_SIZE) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $result = $queryBuilder
                ->select('*')
                ->from($table)
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($chunk, ArrayParameterType::INTEGER)))
                ->executeQuery();
            foreach ($result->iterateAssociative() as $row) {
                $rows[(int)$row['uid']] = $row;
            }
        }
        ksort($rows);

        return $rows;
    }

    /**
     * @param list<int> $uids
     * @return array<int, string> Sorted by title
     */
    public function findTitles(string $table, array $uids): array
    {
        $titles = $this->buildTitles($table, $this->fetchRows($table, $uids));
        asort($titles, SORT_NATURAL | SORT_FLAG_CASE);

        return $titles;
    }

    /**
     * Returns the titles of the list module, but the names of both people for partnerships and further relations.
     *
     * @param array<int, array<string, mixed>> $rows By uid
     * @return array<int, string>
     */
    public function buildTitles(string $table, array $rows): array
    {
        if (!in_array($table, [self::MARRIAGE, self::FURTHER_RELATION], true)) {
            return array_map(static fn (array $row): string => BackendUtility::getRecordTitle($table, $row), $rows);
        }

        $people = array_map(
            static fn (array $row): array => array_merge(...array_map(static fn (string $field): array => self::parseUids($row[$field]), self::OWNERS[$table])),
            $rows
        );
        $names = array_map(
            static fn (array $row): string => (string)$row['label_name'],
            $this->fetchRows(self::PERSON, array_values(array_unique(array_merge(...array_values($people)))))
        );

        return array_map(
            static fn (array $uids): string => implode(' – ', array_map(static fn (int $uid): string => $names[$uid] ?? '#' . $uid, $uids)),
            $people
        );
    }

    public function getTableLabel(string $table): string
    {
        return $GLOBALS['LANG']->sL($GLOBALS['TCA'][$table]['ctrl']['title'] ?? '') ?: $table;
    }

    public function getFieldLabel(string $table, string $field): string
    {
        return rtrim($GLOBALS['LANG']->sL($GLOBALS['TCA'][$table]['columns'][$field]['label'] ?? ''), ': ') ?: $field;
    }

    /**
     * Excludes the versions of workspaces. Some tables have none.
     *
     * @return list<string>
     */
    public static function buildLiveConditions(QueryBuilder $queryBuilder, string $table): array
    {
        return empty($GLOBALS['TCA'][$table]['ctrl']['versioningWS']) ? [] : [$queryBuilder->expr()->eq('t3ver_wsid', 0)];
    }

    /**
     * @return list<int>
     */
    public static function parseUids(mixed $value): array
    {
        return array_values(array_filter(array_map(intval(...), explode(',', (string)$value)), static fn (int $uid): bool => $uid > 0));
    }
}
