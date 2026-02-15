<?php
declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Backend\Form\Wizard\SuggestWizardDefaultReceiver;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Database\Connection;

class PersonSuggestReceiver extends SuggestWizardDefaultReceiver
{
    protected LoggerInterface $logger;

    /**
     * @var \KBM\Genealogy\Domain\Repository\PersonRepository
     */
    protected $personRepository;

    public function __construct(string $table, array $config)
    {
        parent::__construct($table, $config);
        $this->logger = GeneralUtility::makeInstance(LogManager::class)->getLogger(__CLASS__);
    }


    /**
     * WHERE filters go here! (Called by queryTable())
     */
    protected function prepareSelectStatement(): void
    {
        $this->logger->info('Preparing select statement for PersonSuggestReceiver', ['table' => $this->table, 'config' => $this->config]);

        // 1. Let parent add search term + pid restrictions
        parent::prepareSelectStatement();

        // 2. get the uid of the current person
        preg_match('/<> (\d+)/', $this->config['addWhere'], $matches);
        $currentUid = isset($matches[1]) ? (int)$matches[1] : null;

        // 3. get data of the current person to access birth year and gender
        $personRepository = GeneralUtility::makeInstance(PersonRepository::class);
        $currentPerson = $currentUid ? $personRepository->findByUid($currentUid) : null;
        $currentBirthYear = $currentPerson ? $currentPerson->getBirthYear() : 0;
        
        if ($currentBirthYear) {
            $minYear = $currentBirthYear - 85;
            $maxYear = $currentBirthYear - 10;

            // Use positional parameters only (like parent does) to avoid mixing ? and :name
            $this->queryBuilder->andWhere(
                $this->queryBuilder->expr()->eq($this->table . '.gender', $this->queryBuilder->createPositionalParameter($this->config['gender'], Connection::PARAM_STR)),
                $this->queryBuilder->expr()->gt($this->table . '.birth_year', $this->queryBuilder->createPositionalParameter($minYear, Connection::PARAM_INT)),
                $this->queryBuilder->expr()->lt($this->table . '.birth_year', $this->queryBuilder->createPositionalParameter($maxYear, Connection::PARAM_INT))
            );
        };
    }
}
