<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class LocationRegionItemsProcFunc
{
    /**
     * Populates region select items based on selected country.
     *
     * @param array<string, mixed> $config
     */
    public function addRegionItems(array &$config): void
    {
        $config['items'] = [['', 0]];

        $countryUid = $this->resolveCountryUid($config);
        if ($countryUid <= 0) {
            return;
        }

        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('static_countries');

        $countryIsoNumber = $queryBuilder
            ->select('cn_iso_nr')
            ->from('static_countries')
            ->where(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($countryUid, ParameterType::INTEGER))
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();

        if ($countryIsoNumber === false || (int)$countryIsoNumber <= 0) {
            return;
        }

        $regionQueryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('static_country_zones');

        $rows = $regionQueryBuilder
            ->select('uid', 'zn_name_local', 'zn_code')
            ->from('static_country_zones')
            ->where(
                $regionQueryBuilder->expr()->eq(
                    'zn_country_iso_nr',
                    $regionQueryBuilder->createNamedParameter((int)$countryIsoNumber, ParameterType::INTEGER)
                )
            )
            ->orderBy('zn_name_local', 'ASC')
            ->addOrderBy('zn_code', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            $label = trim((string)($row['zn_name_local'] ?? ''));
            if ($label === '') {
                $label = trim((string)($row['zn_code'] ?? ''));
            }

            $uid = (int)($row['uid'] ?? 0);
            if ($uid > 0 && $label !== '') {
                $config['items'][] = [$label, $uid];
            }
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function resolveCountryUid(array $config): int
    {
        $row = $config['row'] ?? null;
        if (!is_array($row)) {
            return 0;
        }

        $raw = $row['country'] ?? 0;
        if (is_array($raw)) {
            $first = reset($raw);
            $raw = $first === false ? 0 : $first;
        }

        if (is_int($raw) || is_float($raw)) {
            return max(0, (int)$raw);
        }

        $value = trim((string)$raw);
        if ($value === '') {
            return 0;
        }

        if (str_contains($value, '_')) {
            [, $value] = explode('_', $value, 2);
        }

        return max(0, (int)$value);
    }
}
