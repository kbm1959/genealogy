<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use KBM\Genealogy\Domain\Repository\PersonRepository;

use TYPO3\CMS\Core\Utility\DebugUtility;

/**
 * Class to build a label for genealogical person records from givenname, birthname and birthyear
 *
 * @author Karl Molter <molter@fh-trier.de>
 */
class PostProcessLabel
{
    /**
     * @param string $status action status: new/update is relevant for us
     * @param string $table db table
     * @param int $id record uid
     * @param array $fieldArray record
     * @param DataHandler $pObj parent object
     * @return void
     */
    /**
    /**
     * personRepository
     *
     * @var \KBM\Genealogy\Domain\Repository\PersonRepository
     */
    protected $personRepository = null;

    /**
     * @param \KBM\Genealogy\Domain\Repository\PersonRepository $personRepository
     */
    public function injectPersonRepository(\KBM\Genealogy\Domain\Repository\PersonRepository $personRepository)
    {
        $this->personRepository = $personRepository;
    }

    /*
    public function processDatamap_postProcessFieldArray(string $status, string $table, int $id, array &$fieldArray, DataHandler $pObj): void
     * 
     */
    public function processDatamap_postProcessFieldArray($status, $table, $id, &$fieldArray, $pObj): void
    {
        //$person = $this->personRepository->findByUid($id);
        $person = 1;
        DebugUtility::debug([
                     'person' => $person,
                     'status' => $status,
                     'table' => $table,
                     'id' => $id,
                     'field_array' => $fieldArray,
                     'pObj' => $pObj,
                 ], 'genealogy');
 
        if ($table === 'tx_genealogy_domain_model_person' && ($status === 'new' || $status === 'update')) {
            if ($status === 'update') {
                $person = $this->getRecords('*', 'tx_genealogy_domain_model_person', $id);
            } else {
                $person = $fieldArray;
            }

            $format = '%s, %s (%s.%s.%s)';

            $newRecord = array_merge($person, $fieldArray);
            $first_name = $this->getFirstName($newRecord['first_name']);

            $name_add = ($newRecord['name_suffix']) ? $this->getRecords('name_suffix_short', 'tx_genealogy_domain_model_namesuffixes', $newRecord['name_suffix']) : [];

            $birth_name = ($newRecord['birth_name']) ? $this->getRecords('sn_name', 'tx_genealogy_domain_model_surnames', $newRecord['birth_name']) : [];

            //$birth_name = trim($birth_name['sn_name'] . ' ' . $name_add['name_suffix_short']);

            $combinedLabel = sprintf(
                $format,
                $birth_name ?: '[unknown]',
                $first_name,
                $newRecord['birth_day'],
                $newRecord['birth_month'],
                $newRecord['birth_year']
            );
            //DebugUtility::debug($combinedLabel, 'kbm_gy - Combined Label');
            
            if (!empty($combinedLabel)) {
                $fieldArray['label_name'] = $combinedLabel;
            }
        }

        if ($table === 'tx_genealogy_domain_model_location' && ($status === 'new' || $status === 'update')) {
            if ($status === 'update') {
                $location = $this->getRecords('*', 'tx_genealogy_domain_model_location', $id);
            } else {
                $location = $fieldArray;
            }

            $format = '%s, %s';

            $newRecord = array_merge($location, $fieldArray);

            $cntld = ($newRecord['country']) ? $this->getRecords('cn_iso_3', 'static_countries', $newRecord['country']) : ['cn_iso_3' => ''];
            $region = ($newRecord['region']) ? $this->getRecords('zn_code', 'static_country_zones', $newRecord['region']) : ['zn_code' => ''];
            $zip = ($newRecord['zip']) ? '[' . $newRecord['zip'] . ']' : '';
            $suffix = ($cntld['cn_iso_3'] || $zip) ? $zip . ' ' . $region['zn_code'] . ' ' . $cntld['cn_iso_3'] : '';
            $city = ($newRecord['city']) ? $newRecord['city'] : '[unknown]';

            $combinedLabel = sprintf(
                $format,
                $city,
                $suffix
            );

            if (!empty($combinedLabel)) {
                $fieldArray['label_name'] = trim($combinedLabel);
            }
        }
    }

    /**
     * Gets a full table record
     *
     * @param string $rows rows from table to get
     * @param string $table table to get record from
     * @param int $uid unique id of the tx_kbmgy_person record to get
     * @return array full tx_kbmgy_person record with associative keys
     */
    protected function getFirstName($ids): string
    {
        $idArray = explode(',', $ids);
        $fname = '';
        foreach ($idArray as $id) {
            $res = $this->getRecords('gn_name', 'tx_genealogy_domain_model_givennames', (int)$id);
            $fname .= ' ' . $res['gn_name'];
        }
        return trim($fname) ?: '[unknown]';
    }

    /**
     * Get selected records from table
     *
     * @param string $rows rows from table to get
     * @param string $table table to get record from
     * @param int $uid unique id of the tx_kbmgy_person record to get
     * @return array full tx_kbmgy_person record with associative keys
     */
    protected function getRecords( $rows,  $table,  $uid): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($table);
        $row = $queryBuilder
            ->select(...GeneralUtility::trimExplode(',', $rows, true))
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, \Doctrine\DBAL\ParameterType::INTEGER))
            )
            ->executeQuery()
            ->fetchAssociative();
        //DebugUtility::debug($row, 'kbm_gy - Combined Label');
        return $row ?? [];
    }
}