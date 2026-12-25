<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Query\Expression\CompositeExpression;
use KBM\Genealogy\Domain\Model\Person;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Repository;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * The repository for people
 */
class PersonRepository extends Repository
{
	/**
	 * Runtime privacy policy resolved by controller for current request.
	 *
	 * @var array{enabled:bool,deathAgo:int,birthAgo:int}|null
	 */
	private ?array $privacyPolicy = null;

	/**
	 * Sets runtime privacy policy for all person-table based queries.
	 *
	 * @param array<string, mixed>|null $privacyPolicy
	 */
	public function setPrivacyPolicy(?array $privacyPolicy): void
	{
		if (!is_array($privacyPolicy)) {
			$this->privacyPolicy = null;

			return;
		}

		$this->privacyPolicy = [
			'enabled' => (bool)($privacyPolicy['enabled'] ?? true),
			'deathAgo' => max(0, (int)($privacyPolicy['deathAgo'] ?? 10)),
			'birthAgo' => max(0, (int)($privacyPolicy['birthAgo'] ?? 110)),
		];
	}

	/**
	 * Returns whether a person uid is visible with current enable fields and privacy policy.
	 */
	public function isUidVisibleByCurrentPolicy(int $uid): bool
	{
		if ($uid <= 0) {
			return false;
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, ParameterType::INTEGER))
			);

		$this->applyPrivacyPolicyConstraint($queryBuilder);

		$result = $queryBuilder->executeQuery()->fetchOne();

		return $result !== false;
	}

	/**
	 * Returns topic aggregates for list modes used by the frontend migration.
	 *
	 * Supported display modes:
	 * - surnames
	 * - givennames
	 * - birthplaces
	 * - livingplaces
	 * - professions
	 * - birthyears
	 *
	 * @param string $displayMode Requested aggregation mode.
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	public function findTopicAggregates(string $displayMode, ?array $storagePageIds = null): array
	{
		$resolvedStoragePageIds = $this->normalizeStoragePageIds(
			$storagePageIds ?? $this->getStoragePageIdsForPersonQueries()
		);

		return match ($displayMode) {
			'surnames' => $this->aggregateSurnames($resolvedStoragePageIds),
			'givennames' => $this->aggregateGivennames($resolvedStoragePageIds),
			'birthplaces' => $this->aggregateBirthPlaces($resolvedStoragePageIds),
			'livingplaces' => $this->aggregateLivingPlaces($resolvedStoragePageIds),
			'professions' => $this->aggregateProfessions($resolvedStoragePageIds),
			'birthyears' => $this->aggregateBirthYears($resolvedStoragePageIds),
			default => [],
		};
	}

	/**
	 * Returns children where person is either father or mother.
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, Person>
	 */
	public function findChildrenOfPerson(int $personUid): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$uids = $queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->or(
					$this->buildGroupReferenceConstraint($queryBuilder, 'father', $personUid),
					$this->buildGroupReferenceConstraint($queryBuilder, 'mother', $personUid)
				)
			)
			->orderBy('birth_year', 'ASC')
			->addOrderBy('uid', 'ASC')
			->executeQuery()
			->fetchFirstColumn();

		return $this->findByUidListInOrder(array_map('intval', $uids));
	}

	/**
	 * Returns children while ignoring privacy policy (still respecting enable fields).
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, Person>
	 */
	public function findChildrenOfPersonIgnoringPrivacy(int $personUid): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$uids = $queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->or(
					$this->buildGroupReferenceConstraint($queryBuilder, 'father', $personUid),
					$this->buildGroupReferenceConstraint($queryBuilder, 'mother', $personUid)
				)
			)
			->orderBy('birth_year', 'ASC')
			->addOrderBy('uid', 'ASC')
			->executeQuery()
			->fetchFirstColumn();

		return $this->findByUidListInOrderIgnoringPrivacy(array_map('intval', $uids));
	}

	/**
	 * Returns siblings of the person based on shared mother or father.
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, Person>
	 */
	public function findSiblingsOfPerson(int $personUid): array
	{
		$parentIds = $this->findParentIds($personUid);

		if ($parentIds['father'] === null && $parentIds['mother'] === null) {
			return [];
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$constraints = [
			$queryBuilder->expr()->neq('uid', $queryBuilder->createNamedParameter($personUid, ParameterType::INTEGER)),
		];

		if ($parentIds['father'] !== null && $parentIds['mother'] !== null) {
			$constraints[] = $queryBuilder->expr()->and(
				$this->buildGroupReferenceConstraint($queryBuilder, 'father', (int)$parentIds['father']),
				$this->buildGroupReferenceConstraint($queryBuilder, 'mother', (int)$parentIds['mother'])
			);
		} elseif ($parentIds['father'] !== null) {
			$constraints[] = $this->buildGroupReferenceConstraint($queryBuilder, 'father', (int)$parentIds['father']);
		} elseif ($parentIds['mother'] !== null) {
			$constraints[] = $this->buildGroupReferenceConstraint($queryBuilder, 'mother', (int)$parentIds['mother']);
		}

		$uids = $queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(...$constraints)
			->orderBy('birth_year', 'ASC')
			->addOrderBy('uid', 'ASC')
			->executeQuery()
			->fetchFirstColumn();

		return $this->findByUidListInOrder(array_map('intval', $uids));
	}

	/**
	 * Returns siblings while ignoring privacy policy (still respecting enable fields).
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, Person>
	 */
	public function findSiblingsOfPersonIgnoringPrivacy(int $personUid): array
	{
		$parentIds = $this->findParentIds($personUid);

		if ($parentIds['father'] === null && $parentIds['mother'] === null) {
			return [];
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$constraints = [
			$queryBuilder->expr()->neq('uid', $queryBuilder->createNamedParameter($personUid, ParameterType::INTEGER)),
		];

		if ($parentIds['father'] !== null && $parentIds['mother'] !== null) {
			$constraints[] = $queryBuilder->expr()->and(
				$this->buildGroupReferenceConstraint($queryBuilder, 'father', (int)$parentIds['father']),
				$this->buildGroupReferenceConstraint($queryBuilder, 'mother', (int)$parentIds['mother'])
			);
		} elseif ($parentIds['father'] !== null) {
			$constraints[] = $this->buildGroupReferenceConstraint($queryBuilder, 'father', (int)$parentIds['father']);
		} elseif ($parentIds['mother'] !== null) {
			$constraints[] = $this->buildGroupReferenceConstraint($queryBuilder, 'mother', (int)$parentIds['mother']);
		}

		$uids = $queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(...$constraints)
			->orderBy('birth_year', 'ASC')
			->addOrderBy('uid', 'ASC')
			->executeQuery()
			->fetchFirstColumn();

		return $this->findByUidListInOrderIgnoringPrivacy(array_map('intval', $uids));
	}

	/**
	 * Returns parent uid references for a person.
	 *
	 * @param int $personUid Person uid.
	 * @return array{father:int|null,mother:int|null}
	 */
	public function findParentIds(int $personUid): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$row = $queryBuilder
			->select('father', 'mother')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($personUid, ParameterType::INTEGER))
			)
			->executeQuery()
			->fetchAssociative();

		if (!is_array($row)) {
			return ['father' => null, 'mother' => null];
		}

		$father = $this->extractGroupReferenceUid($row['father'] ?? null);
		$mother = $this->extractGroupReferenceUid($row['mother'] ?? null);

		return [
			'father' => $father > 0 ? $father : null,
			'mother' => $mother > 0 ? $mother : null,
		];
	}

	/**
	 * Returns spouse ids from marriage relations for a person.
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, int>
	 */
	public function findSpouseIds(int $personUid): array
	{
		$queryBuilder = $this->getQueryBuilderForMarriageTable();
		$directRows = $queryBuilder
			->select('spouse')
			->from('tx_genealogy_domain_model_marriage')
			->where($this->buildGroupReferenceConstraint($queryBuilder, 'self', $personUid))
			->executeQuery()
			->fetchFirstColumn();

		$reverseQueryBuilder = $this->getQueryBuilderForMarriageTable();
		$reverseRows = $reverseQueryBuilder
			->select('self')
			->from('tx_genealogy_domain_model_marriage')
			->where($this->buildGroupReferenceConstraint($reverseQueryBuilder, 'spouse', $personUid))
			->executeQuery()
			->fetchFirstColumn();

		$uids = [];
		foreach (array_merge($directRows, $reverseRows) as $value) {
			$uid = $this->extractGroupReferenceUid($value);
			if ($uid > 0) {
				$uids[$uid] = $uid;
			}
		}
		ksort($uids);

		return array_values($uids);
	}

	/**
	 * Returns ids of explicitly configured further relations.
	 *
	 * @param int $personUid Person uid.
	 * @return array<int, int>
	 */
	public function findFurtherRelationIds(int $personUid): array
	{
		$queryBuilder = $this->getQueryBuilderForFurtherRelationTable();
		$directRows = $queryBuilder
			->select('relation')
			->from('tx_genealogy_domain_model_furtherrelation')
			->where($this->buildGroupReferenceConstraint($queryBuilder, 'rself', $personUid))
			->executeQuery()
			->fetchFirstColumn();

		$reverseQueryBuilder = $this->getQueryBuilderForFurtherRelationTable();
		$reverseRows = $reverseQueryBuilder
			->select('rself')
			->from('tx_genealogy_domain_model_furtherrelation')
			->where($this->buildGroupReferenceConstraint($reverseQueryBuilder, 'relation', $personUid))
			->executeQuery()
			->fetchFirstColumn();

		$uids = [];
		foreach (array_merge($directRows, $reverseRows) as $value) {
			$uid = $this->extractGroupReferenceUid($value);
			if ($uid > 0) {
				$uids[$uid] = $uid;
			}
		}
		ksort($uids);

		return array_values($uids);
	}

	/**
	 * Returns person entities by uid list in deterministic uid order.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, Person>
	 */
	public function findByUidList(array $uids): array
	{
		$uids = array_values(array_unique(array_map('intval', $uids)));
		$uids = array_filter($uids, static fn (int $uid): bool => $uid > 0);
		$uids = $this->filterUidListByPrivacyPolicy($uids);
		if ($uids === []) {
			return [];
		}

		$query = $this->createQuery();
		$query->getQuerySettings()->setRespectStoragePage(false);
		$query->matching($query->in('uid', $uids));

		/** @var array<int, Person> $people */
		$people = iterator_to_array($query->execute(), false);
		usort(
			$people,
			static fn (Person $left, Person $right): int => $left->getUid() <=> $right->getUid()
		);

		return $people;
	}

	/**
	 * Returns lightweight person rows for traversal input enrichment.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, array{uid:int,labelName:string,birthYear:int,father:int,mother:int}>
	 */
	public function findIdentityRowsByUidList(array $uids): array
	{
		$uids = array_values(array_unique(array_map('intval', $uids)));
		$uids = array_filter($uids, static fn (int $uid): bool => $uid > 0);
		if ($uids === []) {
			return [];
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder
			->select('uid', 'label_name', 'birth_year', 'father', 'mother')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->in(
					'uid',
					$queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)
				)
			)
			->orderBy('uid', 'ASC');

		$this->applyPrivacyPolicyConstraint($queryBuilder);

		$rows = $queryBuilder->executeQuery()->fetchAllAssociative();

		$result = [];
		foreach ($rows as $row) {
			$uid = (int)$row['uid'];
			$result[$uid] = [
				'uid' => $uid,
				'labelName' => (string)($row['label_name'] ?? ''),
				'birthYear' => (int)($row['birth_year'] ?? 0),
				'father' => (int)($row['father'] ?? 0),
				'mother' => (int)($row['mother'] ?? 0),
			];
		}

		return $result;
	}

	/**
	 * Returns ordered person uid list for a list mode filter.
	 *
	 * @param string $displayMode
	 * @param int $topicUid
	 * @param string $searchTerm
	 * @param int $limit
	 * @param int $offset
	 * @return array<int, int>
	 */
	public function findPersonUidsForListMode(
		string $displayMode,
		int $topicUid,
		string $searchTerm = '',
		int $limit = 0,
		int $offset = 0,
		?array $storagePageIds = null,
		bool $searchInLabelNameOnly = false
	): array {
		$queryBuilder = $this->buildListModeBaseQuery($displayMode, $topicUid, $searchTerm, $storagePageIds, $searchInLabelNameOnly);

		$queryBuilder
			->select('p.uid')
			->groupBy('p.uid', 'p.label_name', 'p.birth_year')
			->orderBy('p.label_name', 'ASC')
			->addOrderBy('p.birth_year', 'ASC')
			->addOrderBy('p.uid', 'ASC');

		if ($limit > 0) {
			$queryBuilder->setMaxResults($limit);
			$queryBuilder->setFirstResult(max(0, $offset));
		}

		$rows = $queryBuilder->executeQuery()->fetchFirstColumn();

		return array_values(array_map('intval', $rows));
	}

	/**
	 * Counts matching persons for a list mode filter.
	 *
	 * @param string $displayMode
	 * @param int $topicUid
	 * @param string $searchTerm
	 */
	public function countPersonsForListMode(
		string $displayMode,
		int $topicUid,
		string $searchTerm = '',
		?array $storagePageIds = null,
		bool $searchInLabelNameOnly = false
	): int
	{
		$queryBuilder = $this->buildListModeBaseQuery($displayMode, $topicUid, $searchTerm, $storagePageIds, $searchInLabelNameOnly);
		$row = $queryBuilder
			->selectLiteral('COUNT(DISTINCT p.uid) AS cnt')
			->executeQuery()
			->fetchAssociative();

		return (int)($row['cnt'] ?? 0);
	}

	/**
	 * Filters a fixed uid universe by label_name search and returns ordered uids.
	 *
	 * @param array<int, int> $uidUniverse
	 * @return array<int, int>
	 */
	public function findPersonUidsInUniverseByLabelSearch(array $uidUniverse, string $searchTerm): array
	{
		$uidUniverse = array_values(array_unique(array_map('intval', $uidUniverse)));
		$uidUniverse = array_values(array_filter($uidUniverse, static fn (int $uid): bool => $uid > 0));
		if ($uidUniverse === []) {
			return [];
		}

		$searchTerm = trim($searchTerm);
		if ($searchTerm === '') {
			return $uidUniverse;
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder
			->select('p.uid')
			->from('tx_genealogy_domain_model_person', 'p')
			->where(
				$queryBuilder->expr()->and(
					$queryBuilder->expr()->in('p.uid', $queryBuilder->createNamedParameter($uidUniverse, ArrayParameterType::INTEGER)),
					$queryBuilder->expr()->like(
						'p.label_name',
						$queryBuilder->createNamedParameter($this->buildWildcardSearchPattern($searchTerm), ParameterType::STRING)
					)
				)
			)
			->groupBy('p.uid', 'p.label_name', 'p.birth_year')
			->orderBy('p.label_name', 'ASC')
			->addOrderBy('p.birth_year', 'ASC')
			->addOrderBy('p.uid', 'ASC');

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $queryBuilder->executeQuery()->fetchFirstColumn();

		return array_values(array_map('intval', $rows));
	}

	/**
	 * Returns person entities preserving the uid order from input.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, Person>
	 */
	public function findByUidListInOrder(array $uids): array
	{
		$uids = array_values(array_unique(array_map('intval', $uids)));
		$uids = array_filter($uids, static fn (int $uid): bool => $uid > 0);
		$uids = $this->filterUidListByPrivacyPolicy($uids);
		if ($uids === []) {
			return [];
		}

		$orderedPositions = [];
		foreach ($uids as $position => $uid) {
			$orderedPositions[$uid] = $position;
		}

		$query = $this->createQuery();
		$query->getQuerySettings()->setRespectStoragePage(false);
		$query->matching($query->in('uid', $uids));

		/** @var array<int, Person> $people */
		$people = iterator_to_array($query->execute(), false);
		usort(
			$people,
			static fn (Person $left, Person $right): int => ($orderedPositions[$left->getUid()] ?? PHP_INT_MAX)
				<=> ($orderedPositions[$right->getUid()] ?? PHP_INT_MAX)
		);

		return $people;
	}

	/**
	 * Returns person entities preserving uid order while ignoring privacy policy.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, Person>
	 */
	public function findByUidListInOrderIgnoringPrivacy(array $uids): array
	{
		$uids = array_values(array_unique(array_map('intval', $uids)));
		$uids = array_filter($uids, static fn (int $uid): bool => $uid > 0);
		if ($uids === []) {
			return [];
		}

		$orderedPositions = [];
		foreach ($uids as $position => $uid) {
			$orderedPositions[$uid] = $position;
		}

		$query = $this->createQuery();
		$query->getQuerySettings()->setRespectStoragePage(false);
		$query->matching($query->in('uid', $uids));

		/** @var array<int, Person> $people */
		$people = iterator_to_array($query->execute(), false);
		usort(
			$people,
			static fn (Person $left, Person $right): int => ($orderedPositions[$left->getUid()] ?? PHP_INT_MAX)
				<=> ($orderedPositions[$right->getUid()] ?? PHP_INT_MAX)
		);

		return $people;
	}

	/**
	 * Returns modification timestamps indexed by uid.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, int>
	 */
	public function findTimestampsByUidList(array $uids): array
	{
		$uids = array_values(array_unique(array_map('intval', $uids)));
		$uids = array_filter($uids, static fn (int $uid): bool => $uid > 0);
		if ($uids === []) {
			return [];
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder
			->select('uid', 'tstamp')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->in(
					'uid',
					$queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)
				)
			);

		$this->applyPrivacyPolicyConstraint($queryBuilder);

		$rows = $queryBuilder->executeQuery()->fetchAllAssociative();

		$result = [];
		foreach ($rows as $row) {
			$result[(int)$row['uid']] = (int)($row['tstamp'] ?? 0);
		}

		return $result;
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateSurnames(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('s.uid')
			->addSelect('s.sn_name AS topic_label')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->innerJoin('p', 'tx_genealogy_domain_model_surnames', 's', 'p.birth_name = s.uid')
			->groupBy('s.uid', 's.sn_name')
			->orderBy('s.sn_name', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->where(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateGivennames(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('g.uid')
			->addSelect('g.gn_name AS topic_label')
			->addSelectLiteral('COUNT(DISTINCT p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->innerJoin('p', 'tx_genealogy_person_givennames_mm', 'mm', 'mm.uid_local = p.uid')
			->innerJoin('mm', 'tx_genealogy_domain_model_givennames', 'g', 'mm.uid_foreign = g.uid')
			->groupBy('g.uid', 'g.gn_name')
			->orderBy('g.gn_name', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->where(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateBirthPlaces(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('l.uid')
			->addSelect('l.label_name AS topic_label')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->innerJoin('p', 'tx_genealogy_domain_model_location', 'l', 'p.birth_location = l.uid')
			->groupBy('l.uid', 'l.label_name')
			->orderBy('l.label_name', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->where(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateLivingPlaces(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('l.uid')
			->addSelect('l.label_name AS topic_label')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->innerJoin('p', 'tx_genealogy_domain_model_location', 'l', 'p.life_location = l.uid')
			->groupBy('l.uid', 'l.label_name')
			->orderBy('l.label_name', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->where(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateProfessions(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('pr.uid')
			->addSelect('pr.profession AS topic_label')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->innerJoin('p', 'tx_genealogy_domain_model_profession', 'pr', 'p.profession = pr.uid')
			->groupBy('pr.uid', 'pr.profession')
			->orderBy('pr.profession', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->where(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function aggregateBirthYears(?array $storagePageIds): array
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$statement = $queryBuilder
			->select('p.birth_year AS uid')
			->addSelect('p.birth_year AS topic_label')
			->addSelectLiteral('COUNT(p.uid) AS person_count')
			->from('tx_genealogy_domain_model_person', 'p')
			->where($queryBuilder->expr()->gt('p.birth_year', '0'))
			->groupBy('p.birth_year')
			->orderBy('p.birth_year', 'ASC');

		if (is_array($storagePageIds)) {
			$statement->andWhere(
				$queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
			);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		$rows = $statement->executeQuery()->fetchAllAssociative();

		return $this->normalizeAggregateRows($rows);
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
	 */
	private function normalizeAggregateRows(array $rows): array
	{
		$result = [];
		foreach ($rows as $row) {
			$topicUid = (int)($row['uid'] ?? 0);
			$topicLabel = trim((string)($row['topic_label'] ?? ''));
			$personCount = (int)($row['person_count'] ?? 0);

			if ($topicUid <= 0 || $topicLabel === '' || $personCount <= 0) {
				continue;
			}

			$result[] = [
				'topicUid' => $topicUid,
				'topicLabel' => $topicLabel,
				'personCount' => $personCount,
			];
		}

		return $result;
	}

	/**
	 * Resolves storage page ids configured for Extbase queries.
	 *
	 * Returns all non-empty, positive page ids. If storage page restriction is
	 * active but no pid is configured, an empty array is returned.
	 *
	 * @return array<int, int>|null
	 */
	private function getStoragePageIdsForPersonQueries(): ?array
	{
		$querySettings = $this->createQuery()->getQuerySettings();
		if (!$querySettings->getRespectStoragePage()) {
			return null;
		}

		$storagePageIds = array_values(array_filter(array_map('intval', $querySettings->getStoragePageIds())));

		return $this->normalizeStoragePageIds($storagePageIds);
	}

	/**
	 * @return QueryBuilder
	 */
	private function getQueryBuilderForPersonTable(): QueryBuilder
	{
		return GeneralUtility::makeInstance(ConnectionPool::class)
			->getQueryBuilderForTable('tx_genealogy_domain_model_person');
	}

	/**
	 * @return QueryBuilder
	 */
	private function getQueryBuilderForMarriageTable(): QueryBuilder
	{
		return GeneralUtility::makeInstance(ConnectionPool::class)
			->getQueryBuilderForTable('tx_genealogy_domain_model_marriage');
	}

	/**
	 * @return QueryBuilder
	 */
	private function getQueryBuilderForFurtherRelationTable(): QueryBuilder
	{
		return GeneralUtility::makeInstance(ConnectionPool::class)
			->getQueryBuilderForTable('tx_genealogy_domain_model_furtherrelation');
	}

	/**
	 * Builds shared query constraints for list-mode person filtering.
	 *
	 * @param string $displayMode
	 * @param int $topicUid
	 * @param string $searchTerm
	 */
	private function buildListModeBaseQuery(
		string $displayMode,
		int $topicUid,
		string $searchTerm,
		?array $storagePageIds = null,
		bool $searchInLabelNameOnly = false
	): QueryBuilder
	{
		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder->from('tx_genealogy_domain_model_person', 'p');

		switch ($displayMode) {
			case 'surnames':
				$queryBuilder->innerJoin('p', 'tx_genealogy_domain_model_surnames', 's', 'p.birth_name = s.uid');
				break;
			case 'givennames':
				$queryBuilder->innerJoin('p', 'tx_genealogy_person_givennames_mm', 'mm', 'mm.uid_local = p.uid');
				$queryBuilder->innerJoin('mm', 'tx_genealogy_domain_model_givennames', 'g', 'mm.uid_foreign = g.uid');
				break;
			case 'birthplaces':
				$queryBuilder->innerJoin('p', 'tx_genealogy_domain_model_location', 'bl', 'p.birth_location = bl.uid');
				break;
			case 'livingplaces':
				$queryBuilder->innerJoin('p', 'tx_genealogy_domain_model_location', 'll', 'p.life_location = ll.uid');
				break;
			case 'professions':
				$queryBuilder->innerJoin('p', 'tx_genealogy_domain_model_profession', 'pr', 'p.profession = pr.uid');
				break;
			case 'birthyears':
			default:
				break;
		}

		$storagePageIds = $this->normalizeStoragePageIds($storagePageIds ?? $this->getStoragePageIdsForPersonQueries());
		$constraints = [];

		if (is_array($storagePageIds)) {
			$constraints[] = $queryBuilder->expr()->in(
				'p.pid',
				$queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER)
			);
		}

		if ($topicUid > 0) {
			switch ($displayMode) {
				case 'surnames':
					$constraints[] = $queryBuilder->expr()->eq(
						's.uid',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				case 'givennames':
					$constraints[] = $queryBuilder->expr()->eq(
						'g.uid',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				case 'birthplaces':
					$constraints[] = $queryBuilder->expr()->eq(
						'bl.uid',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				case 'livingplaces':
					$constraints[] = $queryBuilder->expr()->eq(
						'll.uid',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				case 'professions':
					$constraints[] = $queryBuilder->expr()->eq(
						'pr.uid',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				case 'birthyears':
					$constraints[] = $queryBuilder->expr()->eq(
						'p.birth_year',
						$queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER)
					);
					break;
				default:
					break;
			}
		}

		$searchTerm = trim($searchTerm);
		if ($searchTerm !== '') {
			$searchPattern = $this->buildWildcardSearchPattern($searchTerm);

			if ($searchInLabelNameOnly) {
				$constraints[] = $queryBuilder->expr()->like(
					'p.label_name',
					$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
				);
			} else {

				switch ($displayMode) {
					case 'surnames':
						$constraints[] = $queryBuilder->expr()->like(
							's.sn_name',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					case 'givennames':
						$constraints[] = $queryBuilder->expr()->like(
							'g.gn_name',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					case 'birthplaces':
						$constraints[] = $queryBuilder->expr()->like(
							'bl.label_name',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					case 'livingplaces':
						$constraints[] = $queryBuilder->expr()->like(
							'll.label_name',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					case 'professions':
						$constraints[] = $queryBuilder->expr()->like(
							'pr.profession',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					case 'birthyears':
						$constraints[] = $queryBuilder->expr()->like(
							'p.birth_year',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
					default:
						$constraints[] = $queryBuilder->expr()->like(
							'p.label_name',
							$queryBuilder->createNamedParameter($searchPattern, ParameterType::STRING)
						);
						break;
				}
			}
		}

		if ($constraints !== []) {
			$queryBuilder->where(...$constraints);
		}

		$this->applyPrivacyPolicyConstraint($queryBuilder, 'p');

		return $queryBuilder;
	}

	/**
	 * Converts user wildcard syntax to SQL LIKE pattern.
	 *
	 * Supported user wildcards:
	 * - * => arbitrary number of characters
	 * - ? => exactly one arbitrary character
	 */
	private function buildWildcardSearchPattern(string $searchTerm): string
	{
		$searchTerm = trim($searchTerm);
		if ($searchTerm === '') {
			return '%';
		}

		$containsWildcard = str_contains($searchTerm, '*') || str_contains($searchTerm, '?');
		$escaped = str_replace('\\', '\\\\', $searchTerm);
		$escaped = str_replace(['%', '_'], ['\\%', '\\_'], $escaped);
		$pattern = str_replace(['*', '?'], ['%', '_'], $escaped);

		if (!$containsWildcard) {
			$pattern = '%' . $pattern . '%';
		}

		return $pattern;
	}

	/**
	 * Normalizes storage page ids and converts empty sets to null (no restriction).
	 *
	 * @param array<int, int>|null $storagePageIds
	 * @return array<int, int>|null
	 */
	private function normalizeStoragePageIds(?array $storagePageIds): ?array
	{
		if ($storagePageIds === null) {
			return null;
		}

		$normalized = array_values(array_filter(array_map('intval', $storagePageIds), static fn (int $pid): bool => $pid > 0));

		return $normalized === [] ? null : $normalized;
	}

	/**
	 * Applies configured privacy policy as additional AND constraint.
	 */
	private function applyPrivacyPolicyConstraint(QueryBuilder $queryBuilder, string $tableAlias = ''): void
	{
		$policy = $this->privacyPolicy;
		if (!is_array($policy) || !($policy['enabled'] ?? true)) {
			return;
		}

		$deathAgo = max(0, (int)($policy['deathAgo'] ?? 10));
		$birthAgo = max(0, (int)($policy['birthAgo'] ?? 110));
		$currentYear = (int)date('Y');

		$deathThreshold = $currentYear - $deathAgo;
		$birthThreshold = $currentYear - $birthAgo;

		$deathYearColumn = $tableAlias !== '' ? $tableAlias . '.death_year' : 'death_year';
		$birthYearColumn = $tableAlias !== '' ? $tableAlias . '.birth_year' : 'birth_year';

		$privacyConstraint = $queryBuilder->expr()->or(
			$queryBuilder->expr()->and(
				$queryBuilder->expr()->gt($deathYearColumn, $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)),
				$queryBuilder->expr()->lte($deathYearColumn, $queryBuilder->createNamedParameter($deathThreshold, ParameterType::INTEGER))
			),
			$queryBuilder->expr()->and(
				$queryBuilder->expr()->eq($deathYearColumn, $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)),
				$queryBuilder->expr()->gt($birthYearColumn, $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)),
				$queryBuilder->expr()->lte($birthYearColumn, $queryBuilder->createNamedParameter($birthThreshold, ParameterType::INTEGER))
			),
			$queryBuilder->expr()->and(
				$queryBuilder->expr()->eq($deathYearColumn, $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)),
				$queryBuilder->expr()->eq($birthYearColumn, $queryBuilder->createNamedParameter(0, ParameterType::INTEGER))
			)
		);

		$queryBuilder->andWhere($privacyConstraint);
	}

	/**
	 * Filters a uid list by the configured privacy policy.
	 *
	 * @param array<int, int> $uids
	 * @return array<int, int>
	 */
	private function filterUidListByPrivacyPolicy(array $uids): array
	{
		if ($uids === []) {
			return [];
		}

		$policy = $this->privacyPolicy;
		if (!is_array($policy) || !($policy['enabled'] ?? true)) {
			return $uids;
		}

		$queryBuilder = $this->getQueryBuilderForPersonTable();
		$queryBuilder
			->select('uid')
			->from('tx_genealogy_domain_model_person')
			->where(
				$queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER))
			);

		$this->applyPrivacyPolicyConstraint($queryBuilder);

		return array_values(array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn()));
	}

	/**
	 * Builds a robust SQL constraint for TYPO3 group fields storing person references.
	 */
	private function buildGroupReferenceConstraint(QueryBuilder $queryBuilder, string $column, int $personUid): CompositeExpression
	{
		$legacyGroupValue = 'tx_genealogy_domain_model_person_' . $personUid;

		return $queryBuilder->expr()->or(
			$queryBuilder->expr()->eq($column, $queryBuilder->createNamedParameter($personUid, ParameterType::INTEGER)),
			$queryBuilder->expr()->eq($column, $queryBuilder->createNamedParameter((string)$personUid, ParameterType::STRING)),
			$queryBuilder->expr()->eq($column, $queryBuilder->createNamedParameter($legacyGroupValue, ParameterType::STRING)),
			$queryBuilder->expr()->like($column, $queryBuilder->createNamedParameter('%,' . $legacyGroupValue . ',%', ParameterType::STRING)),
			$queryBuilder->expr()->like($column, $queryBuilder->createNamedParameter($legacyGroupValue . ',%', ParameterType::STRING)),
			$queryBuilder->expr()->like($column, $queryBuilder->createNamedParameter('%,' . $legacyGroupValue, ParameterType::STRING))
		);
	}

	/**
	 * Extracts a person uid from TYPO3 group field values.
	 */
	private function extractGroupReferenceUid(mixed $value): int
	{
		$raw = trim((string)$value);
		if ($raw === '') {
			return 0;
		}

		if (is_numeric($raw)) {
			return (int)$raw;
		}

		$firstItem = trim(strtok($raw, ','));
		if ($firstItem === '') {
			return 0;
		}

		if (preg_match('/_(\d+)$/', $firstItem, $matches) === 1) {
			return (int)$matches[1];
		}

		return 0;
	}
}
