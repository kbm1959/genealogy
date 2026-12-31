<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

use TYPO3\CMS\Core\Database\ConnectionPool;

final class SubscriptionRepository
{
    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @return list<Subscription>
     */
    public function findActive(): array
    {
        return $this->find(['hidden' => 0]);
    }

    /**
     * @param list<int> $folders
     * @return list<Subscription> Also those that are switched off
     */
    public function findInFolders(array $folders): array
    {
        return array_values(array_filter($this->find([]), static fn (Subscription $subscription): bool => in_array($subscription->pid, $folders, true)));
    }

    public function findByUid(int $uid): ?Subscription
    {
        return $this->find(['uid' => $uid])[0] ?? null;
    }

    /**
     * Only one of two commands that run at the same time gets true.
     */
    public function setLastRun(Subscription $subscription, string $expected, string $new): bool
    {
        return $this->connectionPool->getConnectionForTable(Subscription::TABLE)->update(
            Subscription::TABLE,
            ['last_run' => $new],
            ['uid' => $subscription->uid, 'last_run' => $expected]
        ) === 1;
    }

    /**
     * @param array<string, int> $conditions
     * @return list<Subscription>
     */
    private function find(array $conditions): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(Subscription::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('*')->from(Subscription::TABLE)->where($queryBuilder->expr()->eq('deleted', 0))->orderBy('title')->addOrderBy('uid');
        foreach ($conditions as $field => $value) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($field, $value));
        }

        return array_map(Subscription::fromRow(...), $queryBuilder->executeQuery()->fetchAllAssociative());
    }
}
