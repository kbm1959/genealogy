<?php
declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
//use TYPO3\CMS\Extbase\Utility\DebuggerUtility;

class LabelsUserFunc
{
    public function getLocationLabels(array &$params): void
    {
        $row = $params['row'];

        $city    = (string)($row['city'] ?? '');
        $zip     = (string)($row['zip'] ?? '');
        
        // Handle both plain UIDs (list view) and resolved arrays (edit view)
        $countryUid = 0;
        if (is_array($row['country'] ?? null) && isset($row['country'][0]['uid'])) {
            $countryUid = (int)$row['country'][0]['uid'];
        } else {
            $countryUid = (int)($row['country'] ?? 0);
        }
        
        $regionUid = 0;
        if (is_array($row['region'] ?? null) && isset($row['region'][0]['uid'])) {
            $regionUid = (int)$row['region'][0]['uid'];
        } else {
            $regionUid = (int)($row['region'] ?? 0);
        }

        $countryName = '';
        $regionCode  = '';

        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);

        if ($countryUid > 0) {
            $qbCountry = $connectionPool->getQueryBuilderForTable('static_countries');
            $countryRow = $qbCountry
                ->select('cn_short_local')  // Adjust to your column name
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
                $countryName = (string)($countryRow['cn_short_local'] ?? '');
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

        // Build label
        $parts = [];
        if ($zip !== '') $parts[] = $zip;
        if ($city !== '') $parts[] = $city;

        $suffix = [];
        if ($countryName !== '') $suffix[] = $countryName;
        if ($regionCode !== '') $suffix[] = $regionCode;

        $label = implode(' ', $parts);
        if (!empty($suffix)) {
            $label .= ' (' . implode(', ', $suffix) . ')';
        }

        $params['title'] = trim($label);
    }

    /**
     * Person label: "birth_name, first_name (dd.mm.yyyy)"
     * 
     * @param array $params ['row' => record row, 'title' => &output string]
     */
    public function getPersonLabels(array &$params): void
    {
        $row = $params['row'];

        $birthNameUid = (int)($row['birth_name'] ?? 0);
        $birthYear  = (int)($row['birth_year'] ?? 0);
        $birthMonth = (int)($row['birth_month'] ?? 0);
        $birthDay   = (int)($row['birth_day'] ?? 0);

        $birthName = '';
        $firstNames = '';

        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);

        // 1. Get birth_name from tx_genealogy_domain_model_surnames
        if ($birthNameUid > 0) {
            $qbName = $connectionPool->getQueryBuilderForTable('tx_genealogy_domain_model_surnames');
            $nameRow = $qbName
                ->select('sn_name')  // Adjust to your actual column name
                ->from('tx_genealogy_domain_model_surnames')
                ->where(
                    $qbName->expr()->eq(
                        'uid',
                        $qbName->createNamedParameter($birthNameUid, Connection::PARAM_INT)
                    )
                )
                ->executeQuery()
                ->fetchAssociative();

            if ($nameRow) {
                $birthName = trim((string)$nameRow['sn_name']);
            }
        }

        // 2. Get all first_names via MM table
        $personUid = (int)($row['uid'] ?? 0);
        if ($personUid > 0) {
            $qbMM = $connectionPool->getQueryBuilderForTable('tx_genealogy_person_givennames_mm');
            $firstNameRows = $qbMM
                ->select(
                    'tx_genealogy_domain_model_givennames.gn_name'
                )
                ->from('tx_genealogy_person_givennames_mm')
                ->join(
                    'tx_genealogy_person_givennames_mm',
                    'tx_genealogy_domain_model_givennames',
                    'tx_genealogy_domain_model_givennames',
                    $qbMM->expr()->eq(
                        'tx_genealogy_person_givennames_mm.uid_foreign',
                        $qbMM->quoteIdentifier('tx_genealogy_domain_model_givennames.uid')
                    )
                )
                ->where(
                    $qbMM->expr()->eq(
                        'tx_genealogy_person_givennames_mm.uid_local',
                        $qbMM->createNamedParameter($personUid, Connection::PARAM_INT)
                    )
                )
                ->executeQuery()
                ->fetchAllAssociative();

            $firstNames = [];
            foreach ($firstNameRows as $fnRow) {
                $firstNames[] = trim((string)$fnRow['gn_name']);
            }
            $firstNames = implode(' ', $firstNames);
        }
        // 3. Format birth date
        $birthDate = '';
        if ($birthDay > 0 && $birthMonth > 0 && $birthYear > 0) {
            $birthDate = sprintf(
                '%02d.%02d.%04d',
                $birthDay,
                $birthMonth,
                $birthYear
            );
        }

        // 4. Build final label
        $parts = [];
        if ($birthName !== '') {
            $parts[] = $birthName;
        }
        if ($firstNames !== '') {
            $parts[] = $firstNames;
        }

        $label = implode(', ', $parts);

        if ($birthDate !== '') {
            $label .= ' (' . $birthDate . ')';
        }

        $params['title'] = trim($label);
    }

}