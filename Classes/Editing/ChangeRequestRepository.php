<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Proposals of editors, which are also the log of all edits on the website
 *
 * The table has no TCA on purpose, so it can not be edited in the backend. Entries are never deleted. The only
 * possible change is the decision about an open proposal, which also adds the uid of a new person.
 *
 * @phpstan-type ChangeRequest array{uid:int,pid:int,crdate:int,person:int,is_new:bool,fe_user:int,fe_username:string,status:ChangeRequestStatus,direct:bool,changes:array<string, array{old:string,new:string}>,message:string,reviewer:int,reviewer_name:string,reviewed_at:int,review_comment:string}
 */
final class ChangeRequestRepository
{
    public const TABLE = 'tx_genealogy_changerequest';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @param int $person 0 for a new person
     * @param array<string, array{old:string,new:string}> $changes
     * @param bool $direct Whether the change is saved without a review
     */
    public function add(int $folder, int $person, int $userUid, string $userName, array $changes, string $message, bool $direct): int
    {
        $connection = $this->getConnection();
        $connection->insert(self::TABLE, [
            'pid' => $folder,
            'crdate' => time(),
            'person' => $person,
            'is_new' => (int)($person === 0),
            'fe_user' => $userUid,
            'fe_username' => $userName,
            'status' => ($direct ? ChangeRequestStatus::Accepted : ChangeRequestStatus::Open)->value,
            'direct' => (int)$direct,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'message' => $message,
            'review_comment' => '',
        ]);

        return (int)$connection->lastInsertId();
    }

    /**
     * Closes an open proposal. Returns false if it is not open any more, for example because someone else was faster.
     */
    public function close(int $uid, ChangeRequestStatus $status, int $reviewer = 0, string $reviewerName = '', string $comment = ''): bool
    {
        return $this->getConnection()->update(
            self::TABLE,
            [
                'status' => $status->value,
                'reviewer' => $reviewer,
                'reviewer_name' => $reviewerName,
                'reviewed_at' => time(),
                'review_comment' => $comment,
            ],
            ['uid' => $uid, 'status' => ChangeRequestStatus::Open->value]
        ) === 1;
    }

    /**
     * Adds the uid of a person that was created by a proposal.
     */
    public function setCreatedPerson(int $uid, int $person): void
    {
        $this->getConnection()->update(self::TABLE, ['person' => $person], ['uid' => $uid, 'person' => 0, 'is_new' => 1]);
    }

    /**
     * @return list<string> Names of the uploaded files
     */
    public function findPhotosOfOpenProposals(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select('changes')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('status', $queryBuilder->createNamedParameter(ChangeRequestStatus::Open->value, Connection::PARAM_INT)),
                $queryBuilder->expr()->like('changes', $queryBuilder->createNamedParameter('%"photo\\_new%'))
            )
            ->executeQuery()
            ->fetchFirstColumn();

        $names = [];
        foreach ($rows as $changes) {
            foreach (json_decode((string)$changes, true, 8, JSON_THROW_ON_ERROR) as $field => $change) {
                $row = EditableFields::parseRowField($field);
                if ($row !== null && $row['name'] === EditableFields::ROW_FILE) {
                    $names[] = $change['new'];
                }
            }
        }

        return $names;
    }

    /**
     * @return ChangeRequest|null
     */
    public function findByUid(int $uid): ?array
    {
        return $this->find(['uid' => $uid], limit: 1)[0] ?? null;
    }

    /**
     * @return ChangeRequest|null
     */
    public function findOpen(int $person, int $userUid): ?array
    {
        return $this->find(['person' => $person, 'fe_user' => $userUid, 'status' => ChangeRequestStatus::Open->value], limit: 1)[0] ?? null;
    }

    /**
     * @param list<int> $folders
     * @return list<ChangeRequest> Newest first
     */
    public function findByUser(int $userUid, array $folders): array
    {
        return $this->find(['fe_user' => $userUid], $folders);
    }

    /**
     * @param list<int> $folders
     * @param int $limit The limit of the filter is not applied, so the caller can find out whether there are more entries.
     * @return list<ChangeRequest> Newest first
     */
    public function findForReview(bool $onlyOpen, array $folders, ReviewFilter $filter, int $limit): array
    {
        $conditions = array_filter(['fe_user' => $filter->editor, 'reviewer' => $filter->reviewer]);
        if ($onlyOpen) {
            $conditions['status'] = ChangeRequestStatus::Open->value;
        }

        return $this->find($conditions, $folders, $limit, $filter->getStart(), $filter->getEnd());
    }

    /**
     * @return list<int> All folders with changes
     */
    public function findFolders(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return array_map(intval(...), $queryBuilder->select('pid')->distinct()->from(self::TABLE)->executeQuery()->fetchFirstColumn());
    }

    /**
     * @param list<int> $folders
     * @return array<int, string> Names of all frontend users with changes by uid
     */
    public function findEditors(array $folders): array
    {
        return $this->findUsers('fe_user', 'fe_username', $folders);
    }

    /**
     * @param list<int> $folders
     * @return array<int, string> Names of all backend users who decided about changes by uid
     */
    public function findReviewers(array $folders): array
    {
        return $this->findUsers('reviewer', 'reviewer_name', $folders);
    }

    public function countOpenByUser(int $userUid): int
    {
        return $this->getConnection()->count('uid', self::TABLE, ['fe_user' => $userUid, 'status' => ChangeRequestStatus::Open->value]);
    }

    /**
     * The names come from the log, so users that do not exist any more are included. The latest name of a user counts.
     *
     * @param list<int> $folders
     * @return array<int, string>
     */
    private function findUsers(string $uidField, string $nameField, array $folders): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select($uidField, $nameField)
            ->addSelectLiteral($queryBuilder->expr()->max('uid', 'latest'))
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->gt($uidField, $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('pid', $queryBuilder->createNamedParameter($folders ?: [0], ArrayParameterType::INTEGER))
            )
            ->groupBy($uidField, $nameField)
            ->orderBy('latest')
            ->executeQuery()
            ->fetchAllAssociative();
        $names = array_column($rows, $nameField, $uidField);
        natcasesort($names);

        return $names;
    }

    /**
     * @param array<string, int> $conditions
     * @param list<int>|null $folders
     * @param int|null $start First second of the time range
     * @param int|null $end First second after the time range
     * @return list<ChangeRequest>
     */
    private function find(array $conditions, ?array $folders = null, int $limit = 200, ?int $start = null, ?int $end = null): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->select('*')->from(self::TABLE)->orderBy('uid', 'DESC')->setMaxResults($limit);
        foreach ($conditions as $field => $value) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($field, $queryBuilder->createNamedParameter($value, Connection::PARAM_INT)));
        }
        if ($start !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->gte('crdate', $queryBuilder->createNamedParameter($start, Connection::PARAM_INT)));
        }
        if ($end !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->lt('crdate', $queryBuilder->createNamedParameter($end, Connection::PARAM_INT)));
        }
        if ($folders !== null) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in('pid', $queryBuilder->createNamedParameter($folders ?: [0], ArrayParameterType::INTEGER))
            );
        }

        return array_map($this->mapRow(...), $queryBuilder->executeQuery()->fetchAllAssociative());
    }

    /**
     * @param array<string, mixed> $row
     * @return ChangeRequest
     */
    private function mapRow(array $row): array
    {
        foreach (['uid', 'pid', 'crdate', 'person', 'fe_user', 'reviewer', 'reviewed_at'] as $field) {
            $row[$field] = (int)$row[$field];
        }
        $row['status'] = ChangeRequestStatus::from((int)$row['status']);
        $row['direct'] = (bool)$row['direct'];
        $row['is_new'] = (bool)$row['is_new'];
        $row['changes'] = json_decode((string)$row['changes'], true, 8, JSON_THROW_ON_ERROR);

        return $row;
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE);
    }
}
