<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use Doctrine\DBAL\Schema\Column;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reads the countries and regions of the extension static_info_tables
 *
 * The names are in the current language if static_info_tables has them, otherwise in English (countries) or in the local
 * language (regions).
 */
final class CountryService implements SingletonInterface
{
    private const COUNTRIES = 'static_countries';
    private const REGIONS = 'static_country_zones';

    /**
     * @var array<string, array<int, array{label:string,code:string,number:int}>> By language
     */
    private array $countries = [];

    /**
     * @var array<string, array<int, array{label:string,code:string,country:int}>> By language
     */
    private array $regions = [];

    /**
     * @var array<string, string> By table, language and uid
     */
    private array $names = [];

    /**
     * @var array<string, array<string, int>> Names of the columns as keys, by table
     */
    private array $columns = [];

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @return array<int, array{label:string,code:string,number:int}> By uid. "code" is part of the label of a place, see
     *         {@see \KBM\Genealogy\UserFuncs\LocationLabelsUserFunc}
     */
    public function getCountries(): array
    {
        $language = $this->getLanguage();
        if (!isset($this->countries[$language])) {
            $countries = [];
            foreach ($this->findRecords(self::COUNTRIES, ['cn_iso_3', 'cn_iso_nr'], $language) as $row) {
                $countries[(int)$row['uid']] = [
                    'label' => $row['name'],
                    'code' => (string)$row['cn_iso_3'],
                    'number' => (int)$row['cn_iso_nr'],
                ];
            }
            $this->countries[$language] = $countries;
        }

        return $this->countries[$language];
    }

    /**
     * @return array<int, array{label:string,code:string,country:int}> By uid. "country" is the number of the country, not its uid.
     */
    public function getRegions(): array
    {
        $language = $this->getLanguage();
        if (!isset($this->regions[$language])) {
            $regions = [];
            foreach ($this->findRecords(self::REGIONS, ['zn_code', 'zn_country_iso_nr'], $language) as $row) {
                $regions[(int)$row['uid']] = [
                    'label' => $row['name'],
                    'code' => (string)$row['zn_code'],
                    'country' => (int)$row['zn_country_iso_nr'],
                ];
            }
            $this->regions[$language] = $regions;
        }

        return $this->regions[$language];
    }

    /**
     * Returns the name of a country without reading all of them. It is empty if there is no such country.
     */
    public function getCountryName(int $uid): string
    {
        return $this->getName(self::COUNTRIES, $uid);
    }

    /**
     * Returns the name of a region without reading all of them. It is empty if there is no such region.
     */
    public function getRegionName(int $uid): string
    {
        return $this->getName(self::REGIONS, $uid);
    }

    public function isRegionOf(int $region, int $country): bool
    {
        $number = $this->getCountries()[$country]['number'] ?? 0;

        return $number > 0 && ($this->getRegions()[$region]['country'] ?? 0) === $number;
    }

    private function getName(string $table, int $uid): string
    {
        if ($uid <= 0) {
            return '';
        }
        $language = $this->getLanguage();

        return $this->names[$table . ':' . $language . ':' . $uid] ??= $this->findRecords($table, [], $language, $uid)[0]['name'] ?? '';
    }

    /**
     * @param list<string> $columns
     * @param int $uid Only this record, 0 for all
     * @return list<array<string, mixed>> With the "name", ordered by it
     */
    private function findRecords(string $table, array $columns, string $language, int $uid = 0): array
    {
        $nameColumns = $this->getNameColumns($table, $language);
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $queryBuilder->select('uid', ...$nameColumns, ...$columns)->from($table)->orderBy('uid');
        if ($uid > 0) {
            $queryBuilder->where($queryBuilder->expr()->eq('uid', $uid));
        }

        $rows = [];
        foreach ($queryBuilder->executeQuery()->iterateAssociative() as $row) {
            $row['name'] = '';
            foreach ($nameColumns as $column) {
                $row['name'] = $row['name'] ?: trim((string)$row[$column]);
            }
            $rows[] = $row;
        }
        $collator = new \Collator($language);
        usort($rows, static fn (array $left, array $right): int => (int)$collator->compare($left['name'], $right['name']));

        return $rows;
    }

    /**
     * Returns the columns with names, the best one first. Only English and the local names always exist, other languages
     * have an extension of their own, for example static_info_tables_de.
     *
     * @return non-empty-list<string>
     */
    private function getNameColumns(string $table, string $language): array
    {
        [$prefix, $others] = $table === self::COUNTRIES ? ['cn_short_', ['en', 'local']] : ['zn_name_', ['local', 'en']];
        $this->columns[$table] ??= array_change_key_case(array_flip(array_map(
            static fn (Column $column): string => $column->getName(),
            $this->connectionPool->getConnectionForTable($table)->createSchemaManager()->listTableColumns($table)
        )));

        return array_values(array_filter(
            array_map(static fn (string $suffix): string => $prefix . $suffix, array_unique([$language, ...$others])),
            fn (string $column): bool => isset($this->columns[$table][$column])
        ));
    }

    /**
     * Returns the language of the website, or of the backend user.
     */
    private function getLanguage(): string
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $siteLanguage = $request instanceof ServerRequestInterface && ApplicationType::fromRequest($request)->isFrontend()
            ? $request->getAttribute('language')
            : null;
        $locale = $siteLanguage instanceof SiteLanguage ? $siteLanguage->getLocale() : ($GLOBALS['LANG'] ?? null)?->getLocale();
        $language = $locale?->getLanguageCode() ?? 'en';

        return preg_match('/^[a-z]{2,3}$/D', $language) === 1 ? $language : 'en';
    }
}
