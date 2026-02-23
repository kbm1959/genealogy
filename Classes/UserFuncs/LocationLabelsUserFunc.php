<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class LocationLabelsUserFunc
{
    public function getLocationLabels(array &$params): void
    {
        $row = $params['row'];

        $city = (string)($row['city'] ?? '');
        $zip  = (string)($row['zip'] ?? '');

        // Robust handling for list/edit value shapes
        $countryUid = $this->resolveUid($row['country'] ?? null);
        $regionUid  = $this->resolveUid($row['region'] ?? null);

        $countryName = '';
        $regionCode  = '';

        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);

        if ($countryUid > 0) {
            $qbCountry = $connectionPool->getQueryBuilderForTable('static_countries');
            $countryRow = $qbCountry
                ->select('cn_iso_3')
                ->from('static_countries')
                ->where(
                    $qbCountry->expr()->eq(
                        'uid',
                        $qbCountry->createNamedParameter($countryUid, Connection::PARAM_INT)
                    )
                )
                ->executeQuery()
                ->fetchAssociative();

            if ($countryRow) {
                $countryName = (string)($countryRow['cn_iso_3'] ?? '');
            }
        }

        if ($regionUid > 0) {
            $qbRegion = $connectionPool->getQueryBuilderForTable('static_country_zones');
            $regionRow = $qbRegion
                ->select('zn_code')
                ->from('static_country_zones')
                ->where(
                    $qbRegion->expr()->eq(
                        'uid',
                        $qbRegion->createNamedParameter($regionUid, Connection::PARAM_INT)
                    )
                )
                ->executeQuery()
                ->fetchAssociative();

            if ($regionRow) {
                $regionCode = (string)($regionRow['zn_code'] ?? '');
            }
        }

        $parts = [];
        if ($zip !== '') {
            $parts[] = $zip;
        }
        if ($city !== '') {
            $parts[] = $city;
        }

        $suffix = [];
        if ($countryName !== '') {
            $suffix[] = $countryName;
        }
        if ($regionCode !== '') {
            $suffix[] = $regionCode;
        }

        $label = implode(' ', $parts);
        if (!empty($suffix)) {
            $label .= ' (' . implode(', ', $suffix) . ')';
        }

        $params['title'] = trim($label);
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

    // ...existing code...
}