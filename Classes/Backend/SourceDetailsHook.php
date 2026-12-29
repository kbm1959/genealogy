<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Domain\SourceDetails;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Hook of DataHandler that keeps the lists of sources and the source details together
 *
 * - If a source is removed from the list, its details are deleted, except for those changed at the same time.
 * - The source of new and changed details is added to the list, if it is missing there.
 * - The details of deleted events and further names are deleted, too.
 */
final class SourceDetailsHook
{
    private const TABLE_PREFIX = 'tx_genealogy_domain_model_';
    private const CONTENT_FIELDS = ['fact', 'event', 'furthername', 'source', 'page', 'quote', 'source_link', 'comment'];

    /**
     * @var array<string, array<int, array<string, list<int>>>> Uids of the sources before saving by table, uid and field
     */
    private array $previousLists = [];

    /**
     * @var list<string|int> New and changed source details
     */
    private array $changedDetails = [];

    /**
     * @param array<string, mixed> $values
     */
    public function processDatamap_preProcessFieldArray(array &$values, string $table, string|int $id): void
    {
        if ($table === SourceDetails::TABLE) {
            // The form has one field for the fact and the source.
            $values = [...$values, ...SourceDetails::parseChoice(is_scalar($values['fact'] ?? null) ? (string)$values['fact'] : '') ?? []];
            return;
        }

        $record = $this->removePrefix($table);
        $fields = array_values(array_intersect(SourceDetails::LISTS[$record] ?? [], array_keys($values)));
        if ($fields === [] || !is_numeric($id)) {
            return;
        }
        $row = BackendUtility::getRecord($table, (int)$id, implode(',', $fields), '', false) ?? [];
        foreach ($fields as $field) {
            $this->previousLists[$record][(int)$id][$field] ??= SourceDetails::parseUids($row[$field] ?? '');
        }
    }

    /**
     * @param array<string, mixed> $fieldArray Only the values that really change
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fieldArray): void
    {
        if ($table === SourceDetails::TABLE && ($status === 'new' || array_intersect(self::CONTENT_FIELDS, array_keys($fieldArray)) !== [])) {
            $this->changedDetails[] = $id;
        }
    }

    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $changedUids = array_map(
            static fn (string|int $id): int => (int)(is_numeric($id) ? $id : $dataHandler->substNEWwithIDs[$id] ?? 0),
            $this->changedDetails
        );
        $previousLists = $this->previousLists;
        $this->changedDetails = $this->previousLists = [];

        foreach ($changedUids as $uid) {
            [$table, $recordUid] = SourceDetails::findRecord(BackendUtility::getRecord(SourceDetails::TABLE, $uid) ?? []);
            if ($table !== '') {
                $previousLists[$table][$recordUid] ??= [];
            }
        }

        $data = [];
        $deletedDetails = [];
        foreach ($previousLists as $table => $listsByUid) {
            foreach ($listsByUid as $uid => $lists) {
                $this->compare($table, $uid, $lists, $changedUids, $data, $deletedDetails);
            }
        }
        $this->save($data, $deletedDetails, $dataHandler);
    }

    public function processCmdmap_postProcess(string $command, string $table, string|int $id, mixed $value, DataHandler $dataHandler): void
    {
        $record = $this->removePrefix($table);
        if ($command === 'delete' && in_array($record, SourceDetails::CHILDREN, true)) {
            $this->save([], array_column($this->findDetails($record, (int)$id), 'uid'), $dataHandler);
        } elseif ($command === 'delete' && $table === SourceDetails::TABLE) {
            $this->updateCounters((int)$id);
        }
    }

    /**
     * DataHandler does not update the number of source details of the owner if some of them are deleted.
     */
    private function updateCounters(int $detailUid): void
    {
        $detail = BackendUtility::getRecord(SourceDetails::TABLE, $detailUid, '*', '', false) ?? [];
        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);
        foreach (SourceDetails::OWNERS as $owner) {
            $uid = (int)($detail[$owner] ?? 0);
            if ($uid > 0) {
                $count = $connectionPool->getConnectionForTable(SourceDetails::TABLE)->count('uid', SourceDetails::TABLE, [$owner => $uid, 'deleted' => 0]);
                $connectionPool->getConnectionForTable(self::TABLE_PREFIX . $owner)->update(self::TABLE_PREFIX . $owner, [SourceDetails::FIELD => $count], ['uid' => $uid]);
            }
        }
    }

    /**
     * Compares the lists of sources of a record with its source details.
     *
     * @param array<string, list<int>> $previousLists
     * @param list<int> $changedUids
     * @param array<string, mixed> $data Gets the changed lists
     * @param list<int> $deletedDetails Gets the uids of the source details without a source
     */
    private function compare(string $record, int $uid, array $previousLists, array $changedUids, array &$data, array &$deletedDetails): void
    {
        $table = self::TABLE_PREFIX . $record;
        $details = $this->findDetails($record, $uid);
        $row = $details === [] ? null : BackendUtility::getRecord($table, $uid);
        if ($row === null || (int)($row['t3ver_wsid'] ?? 0) > 0) {
            return;
        }

        foreach ($details as $detail) {
            $field = SourceDetails::LISTS[$record][$detail['fact']] ?? '';
            $source = (int)$detail['source'];
            if ($field === '' || $source === 0) {
                continue;
            }
            $current = SourceDetails::parseUids($data[$table][$uid][$field] ?? $row[$field] ?? '');
            if (in_array($source, $current, true)) {
                continue;
            }
            if (in_array($source, $previousLists[$field] ?? [], true) && !in_array((int)$detail['uid'], $changedUids, true)) {
                $deletedDetails[] = (int)$detail['uid'];
            } else {
                $data[$table][$uid][$field] = implode(',', [...$current, $source]);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $deletedDetails
     */
    private function save(array $data, array $deletedDetails, DataHandler $dataHandler): void
    {
        $commands = [];
        foreach ($deletedDetails as $uid) {
            $commands[SourceDetails::TABLE][$uid]['delete'] = 1;
        }
        if ($data === [] && $commands === []) {
            return;
        }
        $nested = GeneralUtility::makeInstance(DataHandler::class);
        $nested->start($data, $commands, $dataHandler->BE_USER);
        $nested->process_datamap();
        $nested->process_cmdmap();
    }

    /**
     * @param string $record Table without prefix
     * @return list<array<string, mixed>> Without the details of the events and further names of a person or partnership
     */
    private function findDetails(string $record, int $uid): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(SourceDetails::TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $conditions = [
            $queryBuilder->expr()->eq($record, $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
            $queryBuilder->expr()->eq('t3ver_wsid', 0),
        ];
        if (in_array($record, SourceDetails::OWNERS, true)) {
            foreach (SourceDetails::CHILDREN as $child) {
                $conditions[] = $queryBuilder->expr()->eq($child, 0);
            }
        }

        return $queryBuilder
            ->select('uid', 'fact', 'source')
            ->from(SourceDetails::TABLE)
            ->where(...$conditions)
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    private function removePrefix(string $table): string
    {
        return str_starts_with($table, self::TABLE_PREFIX) ? substr($table, strlen(self::TABLE_PREFIX)) : '';
    }
}
