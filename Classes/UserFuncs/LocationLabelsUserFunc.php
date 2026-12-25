<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Builds the backend label of a location: "54290 Trier (DEU, RP)"
 *
 * TYPO3 calls the function once per listed location. As singleton it reads each country and region only once.
 */
class LocationLabelsUserFunc implements SingletonInterface
{
    /**
     * @var array<string, array<int, string>> Codes by table and uid
     */
    private array $codes = [];

    public function getLocationLabels(array &$params): void
    {
        $row = $params['row'];

        // An unknown zip code is stored as 0
        $zip = (int)($row['zip'] ?? 0);
        $name = array_filter(
            [$zip > 0 ? (string)$zip : '', (string)($row['city'] ?? '')],
            static fn (string $part): bool => $part !== ''
        );
        $area = array_filter(
            [
                $this->getCode('static_countries', 'cn_iso_3', $this->resolveUid($row['country'] ?? null)),
                $this->getCode('static_country_zones', 'zn_code', $this->resolveUid($row['region'] ?? null)),
            ],
            static fn (string $part): bool => $part !== ''
        );

        $label = implode(' ', $name);
        if ($area !== []) {
            $label .= ' (' . implode(', ', $area) . ')';
        }

        $params['title'] = trim($label);
    }

    /**
     * Reads the code of a country or region. The result is empty if there is no such record.
     */
    private function getCode(string $table, string $codeField, int $uid): string
    {
        if ($uid <= 0) {
            return '';
        }

        if (!isset($this->codes[$table][$uid])) {
            $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($table);
            $this->codes[$table][$uid] = (string)$queryBuilder
                ->select($codeField)
                ->from($table)
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchOne();
        }

        return $this->codes[$table][$uid];
    }

    /**
     * Resolve a UID from scalar or TYPO3 select/group-like array shapes.
     */
    private function resolveUid(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            return ctype_digit($value) ? (int)$value : 0;
        }

        if (!is_array($value) || $value === []) {
            return 0;
        }

        // Common TYPO3 shapes
        if (isset($value['uid']) && is_scalar($value['uid'])) {
            return (int)$value['uid'];
        }

        if (isset($value[0])) {
            $first = $value[0];
            if (is_array($first) && isset($first['uid']) && is_scalar($first['uid'])) {
                return (int)$first['uid'];
            }
            if (is_scalar($first)) {
                return (int)$first;
            }
        }

        // Fallback: first scalar numeric value anywhere
        foreach ($value as $item) {
            if (is_array($item)) {
                $uid = $this->resolveUid($item);
                if ($uid > 0) {
                    return $uid;
                }
                continue;
            }
            if (is_scalar($item) && (string)$item !== '' && ctype_digit((string)$item)) {
                return (int)$item;
            }
        }

        return 0;
    }
}
