<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\DebugUtility; 

/**
 * Class to build a label for genealogical person records from givenname, birthname and birthyear
 *
 * @author Karl Molter <molter@fh-trier.de>
 */
class PostProcessLabel
{
    /**
     * @var \KBM\Genealogy\Domain\Repository\PersonRepository
     */
    protected $personRepository;

    /**
     * Constructor to inject the PersonRepository
     */
    public function __construct()
    {
        $this->personRepository = GeneralUtility::makeInstance(PersonRepository::class);
    }

    /**
     * @param string $status action status: new/update is relevant for us
     * @param string $table db table
     * @param string $id record uid
     * @param array $fieldArray record
     * @param DataHandler $pObj parent object
     * @return void
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string $id, array &$fieldArray, DataHandler $pObj): void
    {
        //DebugUtility::debug(['status' => $status, 'table' => $table, 'id' => $id, 'fieldArray' => $fieldArray], 'genealogy');
        //die('Debugging PostProcessLabel - remove die() after checking the debug output');
        // get the current language service to access localized labels
        $languageService = GeneralUtility::makeInstance(LanguageServiceFactory::class)
            ->createFromUserPreferences($GLOBALS['BE_USER']);
        $unknown = $languageService->sL('LLL:EXT:genealogy/Resources/Private/Language/locallang.xlf:tx_genealogy_domain_model.unknown');
        
        if ($table === 'tx_genealogy_domain_model_person') {
            if ($status === 'new' || $status === 'update') {
                $person = $this->personRepository->findByUid($id);
                if ($person !== null) {
                    // Build a label based on givenname, birthname, and birthyear
                    $givenName = $this->processObjectStorage($person->getFirstName(), 'getGnName') ?: $unknown;
                    $birthName = $this->processObjectStorage($person->getBirthName(), 'getSnName') ?: $unknown;
                    $birthDay = $person->getBirthDay();
                    $birthMonth = $person->getBirthMonth();
                    $birthYear = $person->getBirthYear();

                    // Combine the values into a DateTime object
                    if ($birthYear === 0 && $birthMonth === 0 && $birthDay === 0) {
                        $formattedBirthDate = $unknown;
                    } elseif ($birthYear === 0 || $birthMonth === 0 || $birthDay === 0) {
                        $day = ($birthDay === 0) ? 'xx' : sprintf('%02d', $birthDay);
                        $month = ($birthMonth === 0) ? 'xx' : sprintf('%02d', $birthMonth);
                        $year = ($birthYear === 0) ? 'xxxx' : $birthYear;
                        $formattedBirthDate = sprintf('%s.%s.%s', $day, $month, $year);
                    } else {
                        $birthDateTime = new \DateTime(sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay));
                        $formattedBirthDate = $birthDateTime->format('d.m.Y');
                    }
                    $label = $birthName . ', ' . $givenName . ' (' . $formattedBirthDate . ')';

                    $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);
                    $q = $connectionPool->getQueryBuilderForTable($table);
                    $connection = $connectionPool->getConnectionByName('Default');
                    $updateSql = 'UPDATE '.$table.' SET label_name = "'.$label.'" WHERE uid = '. $id;
                    $statement = $connection->executeQuery($updateSql);
                }
            }
        }
    }
    
    public function processObjectStorage($objects, $getterMethod)
    {
        //DebugUtility::debug(['objects' => $objects, 'getterMethod' => $getterMethod], 'genealogy');
        if (method_exists($objects, $getterMethod)) {
            return $objects->$getterMethod();
        }
        
        $items = [];
        foreach ($objects as $singleItem) {
            if (method_exists($singleItem, $getterMethod)) {
                $items[] = $singleItem->$getterMethod();
            }
        }
        return implode(' ', $items);
    }
}