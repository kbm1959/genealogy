<?php

declare(strict_types=1);

namespace KBM\Genealogy\Hooks;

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
     * @param int $id record uid
     * @param array $fieldArray record
     * @param DataHandler $pObj parent object
     * @return void
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, $id, array &$fieldArray, DataHandler $pObj): void
    {
        if ($table === 'tx_genealogy_domain_model_person') {
            if ($status === 'new' || $status === 'update') {
                $person = $this->personRepository->findByUid($id);
                if ($person !== null) {
                    // Build a label based on givenname, birthname, and birthyear
                    $givenName = $this->processObjectStorage($person->getFirstName(), 'getGnName');
                    DebugUtility::debug([
                        'field array' => $fieldArray,
                    ], 'genealogy');
                    $birthName = $this->processObjectStorage($person->getBirthName(), 'getSnName');
                    $birthDay = $person->getBirthDay();
                    $birthMonth = $person->getBirthMonth();
                    $birthYear = $person->getBirthYear();

                    // Combine the values into a DateTime object
                    if (is_int($birthDay) && is_int($birthMonth) && is_int($birthYear)) {
                        $birthDateTime = new \DateTime(sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay));
                        $formattedBirthDate = $birthDateTime->format('d.m.Y');
                    } else {
                        $formattedBirthDate = '';
                    }

                    $label = $birthName . ', ' . $givenName . ' (' . $formattedBirthDate . ')';
                    $fieldArray['label_name'] = $label;

                }
            }
        }
    }
    
    public function processObjectStorage($objects, $getterMethod)
    {
        if (method_exists($objects, $getterMethod)) {
            return $objects->$getterMethod();
        }
        
        $items = [];
        foreach ($objects as $singleItem) {
            $items[] = $singleItem->$getterMethod();
        }
        return implode(' ', $items);
    }
}