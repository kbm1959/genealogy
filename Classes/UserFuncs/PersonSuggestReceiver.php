<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use KBM\Genealogy\Domain\Repository\PersonRepository;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Form\Wizard\SuggestWizardDefaultReceiver;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Suggests only suitable people as parents or partners of the edited person
 *
 * Parents: people of the right gender and with a suitable age at the birth of the edited person.
 * Partners: people whose age difference to the edited person is not too large.
 *
 * The limits are configured in the page TSconfig (tx_genealogy.restrictMotherSearch, MotherMinAge, MotherMaxAge, the
 * same for the father, restrictPartnerSearch and maxPartnerAgeDifference), the default values are in
 * Configuration/page.tsconfig.
 */
class PersonSuggestReceiver extends SuggestWizardDefaultReceiver
{
    protected LoggerInterface $logger;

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

        if (!$currentBirthYear) {
            return;
        }

        $settings = BackendUtility::getPagesTSconfig((int)$currentPerson->getPid())['tx_genealogy.'] ?? [];
        if ($this->config['partner'] ?? false) {
            $this->restrictPartners($currentBirthYear, $settings);
        } else {
            $this->restrictParents($currentBirthYear, $settings);
        }
    }

    /**
     * The conditions use positional parameters only (like the parent class does) to avoid mixing ? and :name
     */
    private function restrictParents(int $currentBirthYear, array $settings): void
    {
        $this->queryBuilder->andWhere(
            $this->queryBuilder->expr()->eq($this->table . '.gender', $this->queryBuilder->createPositionalParameter($this->config['gender'], Connection::PARAM_STR))
        );

        $parent = $this->config['gender'] === 'f' ? 'Mother' : 'Father';
        if ((bool)($settings['restrict' . $parent . 'Search'] ?? false)) {
            $this->queryBuilder->andWhere(
                $this->birthYearBetween(
                    $currentBirthYear - (int)$settings[$parent . 'MaxAge'],
                    $currentBirthYear - (int)$settings[$parent . 'MinAge']
                )
            );
        }
    }

    /**
     * People without a birth year are still suggested, their age difference is not known
     */
    private function restrictPartners(int $currentBirthYear, array $settings): void
    {
        if ((bool)($settings['restrictPartnerSearch'] ?? false)) {
            $maxDifference = (int)$settings['maxPartnerAgeDifference'];
            $this->queryBuilder->andWhere(
                $this->queryBuilder->expr()->or(
                    $this->queryBuilder->expr()->eq($this->table . '.birth_year', 0),
                    $this->birthYearBetween($currentBirthYear - $maxDifference, $currentBirthYear + $maxDifference)
                )
            );
        }
    }

    private function birthYearBetween(int $minYear, int $maxYear): CompositeExpression
    {
        return $this->queryBuilder->expr()->and(
            $this->queryBuilder->expr()->gte($this->table . '.birth_year', $this->queryBuilder->createPositionalParameter($minYear, Connection::PARAM_INT)),
            $this->queryBuilder->expr()->lte($this->table . '.birth_year', $this->queryBuilder->createPositionalParameter($maxYear, Connection::PARAM_INT))
        );
    }
}
