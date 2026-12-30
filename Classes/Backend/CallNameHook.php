<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Editing\RelatedRecords;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * Hook of DataHandler that keeps the call name of a person in line with the given names
 *
 * The call name is stored as text. It is removed if it is not one of the given names any more, and changes together
 * with the record of the given name.
 */
#[Autoconfigure(public: true)]
final class CallNameHook
{
    private const PERSON_TABLE = RelatedRecords::TABLE_PREFIX . 'person';
    private const NAME_TABLE = RelatedRecords::TABLE_PREFIX . 'givennames';
    private const MM_TABLE = 'tx_genealogy_person_givennames_mm';

    /**
     * Saving records can start another run of DataHandler, so every run has an entry of its own.
     *
     * @var \WeakMap<DataHandler, array{people: list<int>, names: array<int, array{old: string, new: string}>}>
     */
    private \WeakMap $runs;

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
        $this->runs = new \WeakMap();
    }

    /**
     * @param array<string, mixed> $values
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, string|int $id, array &$values, DataHandler $dataHandler): void
    {
        if ($table !== self::NAME_TABLE || $status !== 'update' || !isset($values['gn_name'])) {
            return;
        }
        $run = $this->getRun($dataHandler);
        $run['names'][(int)$id] = [
            'old' => trim((string)(BackendUtility::getRecord($table, (int)$id, 'gn_name')['gn_name'] ?? '')),
            'new' => trim((string)$values['gn_name']),
        ];
        $this->runs[$dataHandler] = $run;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $values, DataHandler $dataHandler): void
    {
        $uid = $dataHandler->substNEWwithIDs[$id] ?? $id;
        if ($table === self::PERSON_TABLE && MathUtility::canBeInterpretedAsInteger($uid)) {
            $run = $this->getRun($dataHandler);
            $run['people'][] = (int)$uid;
            $this->runs[$dataHandler] = $run;
        }
    }

    /**
     * The given names of new people are only connected at this point.
     */
    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        ['people' => $people, 'names' => $names] = $this->getRun($dataHandler);
        unset($this->runs[$dataHandler]);
        foreach ($names as $uid => $name) {
            $this->rename($uid, $name['old'], $name['new']);
        }
        foreach (array_unique($people) as $uid) {
            $this->removeUnknown($uid);
        }
    }

    /**
     * @return array{people: list<int>, names: array<int, array{old: string, new: string}>}
     */
    private function getRun(DataHandler $dataHandler): array
    {
        return $this->runs[$dataHandler] ?? ['people' => [], 'names' => []];
    }

    private function rename(int $nameUid, string $old, string $new): void
    {
        if ($old === '' || $old === $new) {
            return;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PERSON_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $people = $queryBuilder
            ->select('person.uid')
            ->from(self::PERSON_TABLE, 'person')
            ->join('person', self::MM_TABLE, 'mm', 'mm.uid_local = person.uid')
            ->where(
                $queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->createNamedParameter($nameUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('person.call_name', $queryBuilder->createNamedParameter($old))
            )
            ->executeQuery()
            ->fetchFirstColumn();
        foreach ($people as $uid) {
            $this->save((int)$uid, $new);
        }
    }

    private function removeUnknown(int $uid): void
    {
        $callName = (string)(BackendUtility::getRecord(self::PERSON_TABLE, $uid, 'call_name')['call_name'] ?? '');
        if ($callName === '') {
            return;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::NAME_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $names = $queryBuilder
            ->select('name.gn_name')
            ->from(self::NAME_TABLE, 'name')
            ->join('name', self::MM_TABLE, 'mm', 'mm.uid_foreign = name.uid')
            ->where(
                $queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('name.deleted', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        if (!in_array($callName, array_map(trim(...), $names), true)) {
            $this->save($uid, '');
        }
    }

    private function save(int $uid, string $callName): void
    {
        $this->connectionPool->getConnectionForTable(self::PERSON_TABLE)->update(self::PERSON_TABLE, ['call_name' => $callName], ['uid' => $uid]);
    }
}
