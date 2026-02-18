<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Repository;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * The repository for surnames
 */
class SurnamesRepository extends Repository
{
	/**
	 * Returns all unique surnames referenced by people with the number of persons per surname.
	 *
	 * This method uses a QueryBuilder aggregate query (COUNT + GROUP BY) instead of Extbase
	 * object mapping for performance and to return a simple array structure for Fluid.
	 *
	 * Storage page handling:
	 * - If Extbase query settings respect storage pages, only persons on configured
	 *   storage PIDs (plugin starting point / tt_content.pages) are counted.
	 * - If storage page restriction is active but no storage PID is configured,
	 *   an empty array is returned.
	 *
	 * Example return value:
	 * [
	 *   ['uid' => 12, 'snName' => 'Müller', 'personCount' => 10],
	 *   ['uid' => 34, 'snName' => 'Schmidt', 'personCount' => 1],
	 * ]
	 *
	 * @return array<int, array{uid:int,snName:string,personCount:int}>
	 */
	public function findAllWithPersonCount(): array
	{
		$query = $this->createQuery();
		$querySettings = $query->getQuerySettings();
		$respectStoragePage = $querySettings->getRespectStoragePage();
		$storagePageIds = [];

		if ($respectStoragePage) {
			$storagePageIds = array_values(array_filter(array_map('intval', $querySettings->getStoragePageIds())));

			if ($storagePageIds === []) {
				return [];
			}
		}

		$queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
			->getQueryBuilderForTable('tx_genealogy_domain_model_surnames');

		$statement = $queryBuilder
			->select('s.uid', 's.sn_name')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_surnames', 's')
			->innerJoin(
				's',
				'tx_genealogy_domain_model_person',
				'p',
				$queryBuilder->expr()->eq('p.birth_name', $queryBuilder->quoteIdentifier('s.uid'))
			)
			->groupBy('s.uid', 's.sn_name')
			->orderBy('s.sn_name', 'ASC');

		if ($respectStoragePage) {
			$statement->andWhere(
				$queryBuilder->expr()->in(
					'p.pid',
					$queryBuilder->createNamedParameter($storagePageIds, Connection::PARAM_INT_ARRAY)
				)
			);
		}

		$rows = $statement->executeQuery()->fetchAllAssociative();

		$result = [];
		foreach ($rows as $row) {
			$result[] = [
				'uid' => (int)$row['uid'],
				'snName' => (string)$row['sn_name'],
				'personCount' => (int)$row['person_count'],
			];
		}

		return $result;
	}
}
