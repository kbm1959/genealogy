<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reads the countries and regions of the extension static_info_tables. The names are the same as in the backend form of a place.
 */
final class CountryService implements SingletonInterface
{
    /**
     * @var array<int, array{label:string,code:string,number:int}>|null
     */
    private ?array $countries = null;

    /**
     * @var array<int, array{label:string,code:string,country:int}>|null
     */
    private ?array $regions = null;

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @return array<int, array{label:string,code:string,number:int}> By uid. "code" is part of the label of a place, see
     *         {@see \KBM\Genealogy\UserFuncs\LocationLabelsUserFunc}
     */
    public function getCountries(): array
    {
        if ($this->countries === null) {
            $this->countries = [];
            foreach ($this->findRecords('static_countries', ['cn_short_en', 'cn_iso_3', 'cn_iso_nr'], 'cn_short_en') as $row) {
                $this->countries[(int)$row['uid']] = [
                    'label' => (string)$row['cn_short_en'],
                    'code' => (string)$row['cn_iso_3'],
                    'number' => (int)$row['cn_iso_nr'],
                ];
            }
        }

        return $this->countries;
    }

    /**
     * @return array<int, array{label:string,code:string,country:int}> By uid. "country" is the number of the country, not its uid.
     */
    public function getRegions(): array
    {
        if ($this->regions === null) {
            $this->regions = [];
            foreach ($this->findRecords('static_country_zones', ['zn_name_local', 'zn_code', 'zn_country_iso_nr'], 'zn_name_local') as $row) {
                $this->regions[(int)$row['uid']] = [
                    'label' => (string)$row['zn_name_local'],
                    'code' => (string)$row['zn_code'],
                    'country' => (int)$row['zn_country_iso_nr'],
                ];
            }
        }

        return $this->regions;
    }

    public function isRegionOf(int $region, int $country): bool
    {
        $number = $this->getCountries()[$country]['number'] ?? 0;

        return $number > 0 && ($this->getRegions()[$region]['country'] ?? 0) === $number;
    }

    /**
     * @param list<string> $columns
     * @return list<array<string, mixed>>
     */
    private function findRecords(string $table, array $columns, string $orderBy): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder->select('uid', ...$columns)->from($table)->orderBy($orderBy)->addOrderBy('uid')->executeQuery()->fetchAllAssociative();
    }
}
