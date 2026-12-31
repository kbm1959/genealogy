<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use KBM\Genealogy\Editing\ChangeRequestStatus;
use KBM\Genealogy\Editing\EditableFields;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\UserFuncs\PostProcessLabel;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Merges several entries for the same name, place, source and so on
 *
 * The references are not changed with DataHandler, because its hooks react to such a change as if somebody had chosen
 * something else: they would remove coordinates of addresses and details of sources.
 */
final class RecordMerger
{
    private const PROPOSAL_TABLE = 'tx_genealogy_changerequest';
    private const GIVEN_NAMES = RelatedRecords::TABLE_PREFIX . 'givennames';
    private const NAME_TABLES = [self::GIVEN_NAMES, RelatedRecords::TABLE_PREFIX . 'surnames'];
    private const COPIED_TYPES = ['input', 'text', 'number', 'select', 'group', 'link', 'email'];
    private const IGNORED_FIELDS = ['label_name', 'l10n_parent', 'l10n_diffsource', 'sys_language_uid', 'hidden', 'starttime', 'endtime'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordRelations $relations,
        private readonly ReferenceIndex $referenceIndex,
        private readonly PostProcessLabel $personLabel
    ) {
    }

    /**
     * Everything or nothing is changed.
     *
     * @param int $keptUid The other records are deleted, their references and additional values move to this one
     * @param list<int> $removedUids
     * @return int Number of changed records with a reference
     */
    public function merge(string $table, int $keptUid, array $removedUids, BackendUserAuthentication $user): int
    {
        $removedUids = array_values(array_diff($removedUids, [$keptUid]));
        $rows = $this->relations->fetchRows($table, [$keptUid, ...$removedUids]);
        if (!in_array($table, RecordRelations::SHARED_TABLES, true) || $removedUids === [] || count($rows) !== count(array_unique($removedUids)) + 1 || array_sum(array_column($rows, 'deleted')) > 0) {
            throw new \InvalidArgumentException('The records can not be merged.', 1798740001);
        }

        $connection = $this->connectionPool->getConnectionForTable($table);

        return $connection->transactional(function () use ($table, $keptUid, $removedUids, $rows, $user): int {
            $history = GeneralUtility::makeInstance(RecordHistoryStore::class, RecordHistoryStore::USER_BACKEND, (int)$user->user['uid'], null, $GLOBALS['EXEC_TIME'], 0);
            $changed = [];
            foreach ($this->relations->getRelations() as $relation) {
                if ($relation['target'] !== $table) {
                    continue;
                }
                $changes = $relation['mm'] === ''
                    ? $this->replaceInList($relation['table'], $relation['field'], $keptUid, $removedUids)
                    : $this->replaceInMmTable($relation['table'], $relation['field'], $relation['mm'], $keptUid, $removedUids);
                foreach ($changes as $uid => [$old, $new]) {
                    $changed[$relation['table']][$uid]['oldRecord'][$relation['field']] = $old;
                    $changed[$relation['table']][$uid]['newRecord'][$relation['field']] = $new;
                }
            }
            $this->replaceInProposals($table, $keptUid, $removedUids);

            if (in_array($table, self::NAME_TABLES, true)) {
                $people = array_keys($changed[RecordRelations::PERSON] ?? []);
                if ($table === self::GIVEN_NAMES) {
                    $this->replaceCallNames($people, trim((string)$rows[$keptUid]['gn_name']), array_map(static fn (int $uid): string => trim((string)$rows[$uid]['gn_name']), $removedUids));
                }
                foreach ($people as $uid) {
                    $this->personLabel->updateLabel($uid);
                }
            }

            $numberOfUses = array_sum(array_map(count(...), $changed));
            $additions = $this->collectAdditions($table, $rows[$keptUid], array_intersect_key($rows, array_flip($removedUids)));
            if ($additions !== []) {
                $this->update($table, $keptUid, $additions);
                $changed[$table][$keptUid]['oldRecord'] = [...$changed[$table][$keptUid]['oldRecord'] ?? [], ...array_intersect_key($rows[$keptUid], $additions)];
                $changed[$table][$keptUid]['newRecord'] = [...$changed[$table][$keptUid]['newRecord'] ?? [], ...$additions];
            }
            foreach ($changed as $changedTable => $records) {
                foreach ($records as $uid => $values) {
                    $history->modifyRecord($changedTable, $uid, $values);
                    $this->referenceIndex->updateRefIndexTable($changedTable, $uid);
                }
            }

            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start([], [$table => array_fill_keys($removedUids, ['delete' => 1])], $user);
            $dataHandler->process_cmdmap();
            if ($dataHandler->errorLog !== []) {
                throw new \RuntimeException(implode(' ', $dataHandler->errorLog), 1798740002);
            }

            return $numberOfUses;
        });
    }

    /**
     * Also changes deleted records, so they are complete if somebody restores them.
     *
     * @param list<int> $removedUids
     * @return array<int, array{string, string}> Old and new value by uid
     */
    private function replaceInList(string $table, string $field, int $keptUid, array $removedUids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('uid', $field)
            ->from($table)
            ->where($queryBuilder->expr()->or(...array_map(
                static fn (int $uid): string => $queryBuilder->expr()->inSet($field, (string)$uid),
                $removedUids
            )))
            ->executeQuery()
            ->fetchAllKeyValue();
        $changes = [];
        foreach ($rows as $uid => $old) {
            $new = implode(',', $this->replaceUids(RecordRelations::parseUids($old), $keptUid, $removedUids));
            $this->update($table, (int)$uid, [$field => $new]);
            $changes[(int)$uid] = [(string)$old, $new];
        }

        return $changes;
    }

    /**
     * @param list<int> $removedUids
     * @return array<int, array{string, string}> Old and new value by uid, as lists of uids
     */
    private function replaceInMmTable(string $table, string $field, string $mmTable, int $keptUid, array $removedUids): array
    {
        $connection = $this->connectionPool->getConnectionForTable($mmTable);
        $queryBuilder = $connection->createQueryBuilder();
        $owners = $queryBuilder
            ->select('uid_local')
            ->distinct()
            ->from($mmTable)
            ->where($queryBuilder->expr()->in('uid_foreign', $removedUids))
            ->executeQuery()
            ->fetchFirstColumn();
        $changes = [];
        foreach ($owners as $owner) {
            $old = array_map(intval(...), $connection->select(['uid_foreign'], $mmTable, ['uid_local' => $owner], [], ['sorting' => 'ASC'])->fetchFirstColumn());
            $new = $this->replaceUids($old, $keptUid, $removedUids);
            $connection->delete($mmTable, ['uid_local' => $owner]);
            foreach ($new as $index => $uid) {
                $connection->insert($mmTable, ['uid_local' => $owner, 'uid_foreign' => $uid, 'sorting' => $index + 1]);
            }
            // The field of the record contains the number of relations.
            $this->update($table, (int)$owner, [$field => count($new)]);
            $changes[(int)$owner] = [implode(',', $old), implode(',', $new)];
        }

        return $changes;
    }

    /**
     * @param list<int> $uids
     * @param list<int> $removedUids
     * @return list<int>
     */
    private function replaceUids(array $uids, int $keptUid, array $removedUids): array
    {
        return array_values(array_unique(array_map(static fn (int $uid): int => in_array($uid, $removedUids, true) ? $keptUid : $uid, $uids)));
    }

    /**
     * Open proposals from the website refer to records, too.
     *
     * @param list<int> $removedUids
     */
    private function replaceInProposals(string $table, int $keptUid, array $removedUids): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::PROPOSAL_TABLE);
        $rows = $connection->select(['uid', 'changes'], self::PROPOSAL_TABLE, ['status' => ChangeRequestStatus::Open->value])->fetchAllKeyValue();
        foreach ($rows as $uid => $json) {
            $changes = $previousChanges = (array)json_decode((string)$json, true);
            foreach ($changes as $field => $change) {
                $reference = EditableFields::getReference((string)$field);
                if ($reference === null || RelatedRecords::TABLE_PREFIX . $reference['table'] !== $table || !is_array($change)) {
                    continue;
                }
                foreach (['old', 'new'] as $key) {
                    if (is_string($change[$key] ?? null)) {
                        $changes[$field][$key] = implode("\n", array_unique(array_map(
                            static fn (string $part): string => in_array(RelatedRecords::getUid($part), $removedUids, true) ? '#' . $keptUid : $part,
                            RelatedRecords::split($change[$key])
                        )));
                    }
                }
            }
            if ($changes !== $previousChanges) {
                $connection->update(self::PROPOSAL_TABLE, ['changes' => json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)], ['uid' => $uid]);
            }
        }
    }

    /**
     * The call name is the text of a given name.
     *
     * @param list<int> $people
     * @param list<string> $oldNames
     */
    private function replaceCallNames(array $people, string $newName, array $oldNames): void
    {
        foreach ($this->relations->fetchRows(RecordRelations::PERSON, $people) as $uid => $row) {
            if ($row['call_name'] !== $newName && in_array($row['call_name'], $oldNames, true)) {
                $this->update(RecordRelations::PERSON, $uid, ['call_name' => $newName]);
            }
        }
    }

    /**
     * Returns the values that only the removed records have, and all comments.
     *
     * @param array<string, mixed> $kept
     * @param array<int, array<string, mixed>> $removed
     * @return array<string, mixed>
     */
    private function collectAdditions(string $table, array $kept, array $removed): array
    {
        $values = $kept;
        foreach ($GLOBALS['TCA'][$table]['columns'] as $field => $column) {
            $type = $column['config']['type'];
            if (in_array($field, self::IGNORED_FIELDS, true) || !in_array($type, self::COPIED_TYPES, true)) {
                continue;
            }
            foreach ($removed as $row) {
                $value = trim((string)$row[$field]);
                $previousValue = trim((string)$values[$field]);
                if (in_array($value, ['', '0'], true)) {
                    continue;
                }
                if (in_array($previousValue, ['', '0'], true)) {
                    $values[$field] = $row[$field];
                } elseif ($type === 'text' && !str_contains($previousValue, $value)) {
                    $values[$field] = $previousValue . "\n" . $value;
                }
            }
        }

        return array_diff_assoc(array_map(strval(...), $values), array_map(strval(...), $kept));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function update(string $table, int $uid, array $values): void
    {
        $this->connectionPool->getConnectionForTable($table)->update(
            $table,
            [...$values, 'tstamp' => $GLOBALS['EXEC_TIME']],
            ['uid' => $uid],
            ['tstamp' => Connection::PARAM_INT]
        );
    }
}
