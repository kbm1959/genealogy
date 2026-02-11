<?php
namespace KBM\Genealogy\UserFuncs;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class MotherFilter
{
    public function filterMothers(array $parameters, object $parentObject): array
    {
        $pid = $parameters['pid'] ?? 0;
        $excludeUid = $parameters['excludeUid'] ?? 0;
        
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('tx_genealogy_domain_model_person');
            
        $values = $queryBuilder
            ->select('*')
            ->from('tx_genealogy_domain_model_person')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pid)),
                $queryBuilder->expr()->neq('uid', $queryBuilder->createNamedParameter($excludeUid)),
                $queryBuilder->expr()->eq('gender', $queryBuilder->createNamedParameter('f'))
            )
            ->orderBy('birth_year')
            ->executeQuery()
            ->fetchAllAssociative();
            
        return $values;
    }
}
