<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\DBAL\ParameterType;
use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Domain\Model\FurtherRelation;
use KBM\Genealogy\Domain\Model\Marriage;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\PrivacyPolicy;
use KBM\Genealogy\Service\CountryService;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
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
 * The repository for people
 *
 * Lists and family structures are determined with plain SQL that only reads uids. The people themselves
 * are loaded afterwards with a single query, see {@see self::findByUids()}.
 */
class PersonRepository extends Repository
{
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';
    private const EVENT_TABLE = 'tx_genealogy_domain_model_event';
    private const SOURCE_TABLE = 'tx_genealogy_domain_model_source';
    private const FURTHER_NAME_TABLE = 'tx_genealogy_domain_model_furthername';

    /**
     * Describes where each list mode finds its topics.
     *
     * - uid, label: columns that identify and name a topic
     * - table: table with the topic records, joined as "topic"
     * - personColumn: column of the person table that contains the topic uid
     * - mmTable: relation table, if a person can have several topics
     * - isResidence: the topics are the places of the current address and of all events of the type "Residence"
     */
    private const TOPICS = [
        'surnames' => [
            'uid' => 'topic.uid',
            'label' => 'topic.sn_name',
            'comment' => 'topic.sn_comment',
            'source' => 'sn_source',
            'table' => 'tx_genealogy_domain_model_surnames',
            'personColumn' => 'birth_name',
        ],
        'givennames' => [
            'uid' => 'topic.uid',
            'label' => 'topic.gn_name',
            'comment' => 'topic.gn_comment',
            'source' => 'gn_source',
            'table' => 'tx_genealogy_domain_model_givennames',
            'mmTable' => 'tx_genealogy_person_givennames_mm',
        ],
        'birthplaces' => [
            'uid' => 'topic.uid',
            'label' => 'topic.city',
            'comment' => 'topic.lo_comment',
            'source' => 'lo_source',
            'table' => 'tx_genealogy_domain_model_location',
            'personColumn' => 'birth_location',
        ],
        'livingplaces' => [
            'uid' => 'topic.uid',
            'label' => 'topic.city',
            'comment' => 'topic.lo_comment',
            'source' => 'lo_source',
            'table' => 'tx_genealogy_domain_model_location',
            'isResidence' => true,
        ],
        'professions' => [
            'uid' => 'topic.uid',
            'label' => 'topic.profession',
            'comment' => 'topic.p_comment',
            'table' => 'tx_genealogy_domain_model_profession',
            'personColumn' => 'profession',
        ],
        // The year itself is the topic, so there is no table to join.
        'birthyears' => [
            'uid' => 'p.birth_year',
            'label' => 'p.birth_year',
        ],
    ];

    /**
     * Privacy policy of the current request. Without a policy all people are visible.
     */
    private ?PrivacyPolicy $privacyPolicy = null;

    /**
     * Sets the privacy policy for the current request.
     */
    public function setPrivacyPolicy(?PrivacyPolicy $privacyPolicy): void
    {
        $this->privacyPolicy = $privacyPolicy;
    }

    /**
     * Returns whether the privacy policy allows to show a person that is already loaded.
     */
    public function isVisible(Person $person): bool
    {
        return $this->privacyPolicy === null
            || $this->privacyPolicy->isVisible((int)$person->getBirthYear(), (int)$person->getDeathYear());
    }

    /**
     * Returns whether a person uid is visible with current enable fields and privacy policy.
     */
    public function isUidVisibleByCurrentPolicy(int $uid): bool
    {
        $queryBuilder = $this->createPersonQueryBuilder();
        $queryBuilder
            ->select('p.uid')
            ->where($queryBuilder->expr()->eq('p.uid', $queryBuilder->createNamedParameter($uid, ParameterType::INTEGER)));
        $this->privacyPolicy?->applyTo($queryBuilder, 'p');

        return $queryBuilder->executeQuery()->fetchOne() !== false;
    }

    /**
     * Returns the folder of a person, or 0 if there is no such person.
     */
    public function findFolderOfPerson(int $uid): int
    {
        $queryBuilder = $this->createPersonQueryBuilder();

        return (int)$queryBuilder
            ->select('p.pid')
            ->where($queryBuilder->expr()->eq('p.uid', $queryBuilder->createNamedParameter($uid, ParameterType::INTEGER)))
            ->executeQuery()
            ->fetchOne();
    }

    /**
     * Returns the folders that are searched for people: the given ones or all folders with people.
     *
     * @param array<int, int>|null $storagePageIds
     * @return list<int>
     */
    public function findFolders(?array $storagePageIds): array
    {
        return $this->resolveStoragePageIds($storagePageIds) ?: array_map(
            intval(...),
            $this->createPersonQueryBuilder()->select('p.pid')->distinct()->executeQuery()->fetchFirstColumn()
        );
    }

    /**
     * Returns the visible people of a folder with the data needed to suggest them, ordered by name.
     *
     * @return array<int, array{uid:int,label_name:string,gender:string,birth_year:int}> Indexed by uid
     */
    public function findSuggestions(int $folder): array
    {
        $queryBuilder = $this->createPersonQueryBuilder();
        $queryBuilder
            ->select('p.uid', 'p.label_name', 'p.gender', 'p.birth_year')
            ->where($queryBuilder->expr()->eq('p.pid', $queryBuilder->createNamedParameter($folder, ParameterType::INTEGER)))
            ->orderBy('p.label_name')
            ->addOrderBy('p.uid');
        $this->privacyPolicy?->applyTo($queryBuilder, 'p');

        $people = [];
        foreach ($queryBuilder->executeQuery()->iterateAssociative() as $row) {
            $people[(int)$row['uid']] = [
                'uid' => (int)$row['uid'],
                'label_name' => trim((string)$row['label_name']),
                'gender' => (string)$row['gender'],
                'birth_year' => (int)$row['birth_year'],
            ];
        }

        return $people;
    }

    /**
     * Finds visible people who are probably the same as a new person: same surname and first given name, and no
     * different year of birth.
     *
     * @return array<int, string> Labels by uid
     */
    public function findSimilarPeople(int $folder, string $surname, string $givenName, int $birthYear): array
    {
        if ($surname === '' || $givenName === '') {
            return [];
        }

        $pattern = '/^' . preg_quote($surname . ', ' . $givenName, '/') . '(?!\p{L})/iu';
        $people = array_filter(
            $this->findSuggestions($folder),
            static fn (array $person): bool => preg_match($pattern, $person['label_name']) === 1
                && ($birthYear === 0 || $person['birth_year'] === 0 || abs($person['birth_year'] - $birthYear) <= 1)
        );

        return array_column($people, 'label_name', 'uid');
    }

    /**
     * Returns people indexed by uid, in the order of the given uids.
     *
     * The privacy policy is not applied, use {@see self::isVisible()} for the result.
     *
     * @param array<int, int> $uids
     * @return array<int, Person>
     */
    public function findByUids(array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $query = $this->createQuery();
        $query->getQuerySettings()->setRespectStoragePage(false);
        $query->matching($query->in('uid', array_unique($uids)));

        $foundPeople = [];
        foreach ($query->execute() as $person) {
            $foundPeople[(int)$person->getUid()] = $person;
        }

        $people = [];
        foreach ($uids as $uid) {
            if (isset($foundPeople[$uid])) {
                $people[$uid] = $foundPeople[$uid];
            }
        }

        return $people;
    }

    /**
     * Returns the parent uids of people, 0 stands for an unknown parent.
     *
     * @param array<int, int> $personUids
     * @return array<int, array{father:int,mother:int}> Indexed by the uid of the person
     */
    public function findParentUids(array $personUids): array
    {
        $queryBuilder = $this->createPersonQueryBuilder();
        $queryBuilder->where(
            $queryBuilder->expr()->in('p.uid', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER))
        );

        return $this->fetchParentUids($queryBuilder);
    }

    /**
     * Returns all children of the given people, each with the uids of both parents.
     *
     * @param array<int, int> $parentUids
     * @return array<int, array{father:int,mother:int}> Indexed by the uid of the child, ordered by birth year and uid
     */
    public function findChildrenWithParentUids(array $parentUids): array
    {
        $queryBuilder = $this->createPersonQueryBuilder();
        $references = $queryBuilder->createNamedParameter($this->buildReferences($parentUids), ArrayParameterType::STRING);
        $queryBuilder
            ->where(
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->in('p.father', $references),
                    $queryBuilder->expr()->in('p.mother', $references)
                )
            )
            ->orderBy('p.birth_year', 'ASC')
            ->addOrderBy('p.uid', 'ASC');

        return $this->fetchParentUids($queryBuilder);
    }

    /**
     * Returns the marriages and partnerships of a person.
     *
     * @return array<int, Marriage> Indexed by the uid of the spouse, ordered by marriage year and uid
     */
    public function findMarriages(int $personUid): array
    {
        $marriages = $this->findRelations(Marriage::class, 'self', 'spouse', $personUid);
        uasort(
            $marriages,
            static fn (Marriage $left, Marriage $right): int => (int)$left->getMarriageYear() <=> (int)$right->getMarriageYear()
        );

        return $marriages;
    }

    /**
     * Returns all explicitly configured further relations of a person.
     *
     * @return array<int, FurtherRelation> Indexed by the uid of the related person, ordered by uid
     */
    public function findFurtherRelations(int $personUid): array
    {
        return $this->findRelations(FurtherRelation::class, 'rself', 'relation', $personUid);
    }

    /**
     * Returns the topics of a list mode with the number of people assigned to them.
     *
     * Topics with exactly one person also contain the uid of this person, unless the person is hidden by the privacy
     * policy.
     *
     * @param array<int, int>|null $storagePageIds
     * @param int $topicUid Restricts the result to this topic if greater than 0
     * @return list<array{topicUid:int,topicLabel:string,name:string,comment:string,personCount:int,singlePersonUid:int}>
     */
    public function findTopicAggregates(string $displayMode, ?array $storagePageIds = null, int $topicUid = 0): array
    {
        if (!isset(self::TOPICS[$displayMode])) {
            return [];
        }

        ['uid' => $uidColumn, 'label' => $labelColumn] = self::TOPICS[$displayMode];
        $isPlace = $labelColumn === 'topic.city';
        $commentColumn = self::TOPICS[$displayMode]['comment'] ?? '';
        $queryBuilder = $this->createListModeQueryBuilder($displayMode, $topicUid, $storagePageIds);
        if ($isPlace) {
            // Some places have only a country. The code of the country distinguishes places with the same name.
            $queryBuilder
                ->leftJoin('topic', 'static_countries', 'country', 'country.uid = topic.country')
                ->addSelectLiteral('MIN(country.cn_iso_2) AS country_code', 'MIN(country.uid) AS country_uid');
        }
        if ($commentColumn !== '') {
            $queryBuilder->addSelectLiteral('MIN(' . $commentColumn . ') AS topic_comment');
        }
        $rows = $queryBuilder
            ->addSelect($uidColumn . ' AS topic_uid', $labelColumn . ' AS topic_label')
            ->addSelectLiteral('COUNT(DISTINCT p.uid) AS person_count', 'MIN(p.uid) AS first_person_uid')
            // Only used for topics with one person, so these are the years of this person.
            ->addSelectLiteral('MIN(p.birth_year) AS birth_year', 'MIN(p.death_year) AS death_year')
            ->groupBy($uidColumn, $labelColumn)
            ->orderBy($labelColumn, 'ASC')
            ->addOrderBy($uidColumn, 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $countryService = GeneralUtility::makeInstance(CountryService::class);
        $topics = [];
        foreach ($rows as $row) {
            $name = $label = trim((string)$row['topic_label']);
            if ($isPlace) {
                $label = $label === '' ? $countryService->getCountryName((int)$row['country_uid']) : trim($label . ' ' . ($row['country_code'] ? '(' . $row['country_code'] . ')' : ''));
            }
            if ((int)$row['topic_uid'] <= 0 || $label === '') {
                continue;
            }

            $personCount = (int)$row['person_count'];
            $isSinglePersonVisible = $personCount === 1
                && ($this->privacyPolicy?->isVisible((int)$row['birth_year'], (int)$row['death_year']) ?? true);
            $topics[] = [
                'topicUid' => (int)$row['topic_uid'],
                'topicLabel' => $label,
                'name' => $name,
                'comment' => (string)($row['topic_comment'] ?? ''),
                'personCount' => $personCount,
                'singlePersonUid' => $isSinglePersonVisible ? (int)$row['first_person_uid'] : 0,
            ];
        }

        return $topics;
    }

    /**
     * Returns the topics that have a source which is not hidden or deleted.
     *
     * @return array<int, true> By uid of the topic
     */
    public function findTopicsWithSource(string $displayMode): array
    {
        ['table' => $table, 'source' => $column] = self::TOPICS[$displayMode];
        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);
        $queryBuilder = $connectionPool->getQueryBuilderForTable($table);
        $sources = $queryBuilder
            ->select('uid', $column)
            ->from($table)
            ->where($queryBuilder->expr()->isNotNull($column), $queryBuilder->expr()->neq($column, $queryBuilder->createNamedParameter('')))
            ->executeQuery()
            ->fetchAllKeyValue();
        $sources = array_filter(array_map(intval(...), $sources));
        if ($sources === []) {
            return [];
        }

        $queryBuilder = $connectionPool->getQueryBuilderForTable(self::SOURCE_TABLE);
        $visible = $queryBuilder
            ->select('uid')
            ->from(self::SOURCE_TABLE)
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter(array_values(array_unique($sources)), ArrayParameterType::INTEGER)))
            ->executeQuery()
            ->fetchFirstColumn();

        return array_map(static fn (): bool => true, array_intersect($sources, array_map(intval(...), $visible)));
    }

    /**
     * Returns ordered person uid list for a list mode filter.
     *
     * The list contains people hidden by the privacy policy, use {@see self::isVisible()} for the result.
     *
     * @param int $limit Maximum number of uids, 0 for all
     * @param array<int, int>|null $storagePageIds
     * @param bool $searchInLabelNameOnly Search in the label of the person instead of the topic
     * @return list<int>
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
        $queryBuilder = $this->createListModeQueryBuilder($displayMode, $topicUid, $storagePageIds, $searchTerm, $searchInLabelNameOnly)
            ->select('p.uid')
            ->groupBy('p.uid', 'p.label_name', 'p.birth_year')
            ->orderBy('p.label_name', 'ASC')
            ->addOrderBy('p.birth_year', 'ASC')
            ->addOrderBy('p.uid', 'ASC');

        if ($limit > 0) {
            $queryBuilder->setMaxResults($limit)->setFirstResult(max(0, $offset));
        }

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * Returns whether a search for this surname finds people who have it as a further name.
     *
     * @param array<int, int>|null $storagePageIds
     */
    public function isFurtherSurname(string $surname, ?array $storagePageIds = null): bool
    {
        $queryBuilder = $this->createPersonQueryBuilder();
        $queryBuilder
            ->select('p.uid')
            ->innerJoin('p', self::FURTHER_NAME_TABLE, 'name', 'name.person = p.uid')
            ->where($queryBuilder->expr()->eq('name.surname', $queryBuilder->createNamedParameter(trim($surname))))
            ->setMaxResults(1);
        $storagePageIds = $this->resolveStoragePageIds($storagePageIds);
        if ($storagePageIds !== []) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
            );
        }
        $this->removeHiddenPeopleFromSearch($queryBuilder, $surname);

        try {
            return $queryBuilder->executeQuery()->fetchOne() !== false;
        } catch (TableNotFoundException) {
            // The database structure was not updated after an update of the extension.
            return false;
        }
    }

    /**
     * Counts matching persons for a list mode filter.
     *
     * @param array<int, int>|null $storagePageIds
     * @param bool $searchInLabelNameOnly Search in the label of the person instead of the topic
     */
    public function countPersonsForListMode(
        string $displayMode,
        int $topicUid,
        string $searchTerm = '',
        ?array $storagePageIds = null,
        bool $searchInLabelNameOnly = false
    ): int {
        return (int)$this->createListModeQueryBuilder($displayMode, $topicUid, $storagePageIds, $searchTerm, $searchInLabelNameOnly)
            ->selectLiteral('COUNT(DISTINCT p.uid)')
            ->executeQuery()
            ->fetchOne();
    }

    /**
     * Builds the shared part of all list mode queries: joins, filters and privacy policy.
     *
     * Lists contain hidden people, but a search must not reveal what is hidden. The label of a person contains the name
     * and the birth date, so hidden people are only found if their names are shown and the search term has no digits.
     *
     * @param array<int, int>|null $storagePageIds
     */
    private function createListModeQueryBuilder(
        string $displayMode,
        int $topicUid,
        ?array $storagePageIds,
        string $searchTerm = '',
        bool $searchInLabelNameOnly = false
    ): QueryBuilder {
        $queryBuilder = $this->createPersonQueryBuilder();
        $topic = self::TOPICS[$displayMode] ?? [];

        if (isset($topic['mmTable'])) {
            $queryBuilder
                ->innerJoin('p', $topic['mmTable'], 'mm', 'mm.uid_local = p.uid')
                ->innerJoin('mm', $topic['table'], 'topic', 'mm.uid_foreign = topic.uid');
        } elseif (isset($topic['isResidence'])) {
            $expression = $queryBuilder->expr();
            $queryBuilder
                ->leftJoin('p', self::EVENT_TABLE, 'residence', (string)$expression->and(
                    'residence.person = p.uid',
                    $expression->eq('residence.event_type', $queryBuilder->createNamedParameter(Address::RESIDENCE))
                ))
                ->innerJoin('p', $topic['table'], 'topic', (string)$expression->or(
                    'topic.uid = residence.event_location',
                    '(p.address_in_use = 1 AND topic.uid = p.city)'
                ));
        } elseif (isset($topic['table'])) {
            $queryBuilder->innerJoin('p', $topic['table'], 'topic', 'p.' . $topic['personColumn'] . ' = topic.uid');
        }

        $storagePageIds = $this->resolveStoragePageIds($storagePageIds);
        if ($storagePageIds !== []) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in('p.pid', $queryBuilder->createNamedParameter($storagePageIds, ArrayParameterType::INTEGER))
            );
        }

        if ($topicUid > 0 && isset($topic['uid'])) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->eq($topic['uid'], $queryBuilder->createNamedParameter($topicUid, ParameterType::INTEGER))
            );
        }

        $searchTerm = trim($searchTerm);
        if ($searchTerm !== '') {
            $searchColumn = $searchInLabelNameOnly ? 'p.label_name' : ($topic['label'] ?? 'p.label_name');
            $pattern = $this->buildSearchPattern($searchTerm);
            $condition = $queryBuilder->expr()->like($searchColumn, $queryBuilder->createNamedParameter($pattern));
            $furtherNameUids = $searchColumn === 'p.label_name' ? $this->findUidsByFurtherName($pattern) : [];
            if ($furtherNameUids !== []) {
                $condition = $queryBuilder->expr()->or($condition, $queryBuilder->expr()->in('p.uid', $furtherNameUids));
            }
            $queryBuilder->andWhere($condition);
        }

        if ($searchTerm !== '') {
            $this->removeHiddenPeopleFromSearch($queryBuilder, $searchTerm);
        }

        return $queryBuilder;
    }

    /**
     * A search must not reveal what is hidden, see {@see self::createListModeQueryBuilder()}.
     */
    private function removeHiddenPeopleFromSearch(QueryBuilder $queryBuilder, string $searchTerm): void
    {
        if (!$this->privacyPolicy?->showsNames() || preg_match('/\d/', $searchTerm) === 1) {
            $this->privacyPolicy?->applyTo($queryBuilder, 'p');
        }
    }

    /**
     * Finds the people with a further name like "Muster, Johann" or "Johann Muster".
     *
     * The result contains hidden people, the calling query has to remove them.
     *
     * @return list<int>
     */
    private function findUidsByFurtherName(string $pattern): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(self::FURTHER_NAME_TABLE);
        $surname = $queryBuilder->quoteIdentifier('surname');
        $givenNames = $queryBuilder->quoteIdentifier('given_names');
        $parameter = $queryBuilder->createNamedParameter($pattern);
        $queryBuilder
            ->select('person')
            ->distinct()
            ->from(self::FURTHER_NAME_TABLE)
            ->where($queryBuilder->expr()->or(
                sprintf('CONCAT(%s, %s, %s) LIKE %s', $surname, $queryBuilder->quote(', '), $givenNames, $parameter),
                sprintf('CONCAT(%s, %s, %s) LIKE %s', $givenNames, $queryBuilder->quote(' '), $surname, $parameter)
            ));

        try {
            return array_map(intval(...), $queryBuilder->executeQuery()->fetchFirstColumn());
        } catch (TableNotFoundException) {
            // The database structure was not updated after an update of the extension.
            return [];
        }
    }

    /**
     * Creates a query on the person table with the alias "p".
     */
    private function createPersonQueryBuilder(): QueryBuilder
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable(self::PERSON_TABLE)
            ->from(self::PERSON_TABLE, 'p');
    }

    /**
     * Returns the pages to search for people. An empty array means no restriction.
     *
     * @param array<int, int>|null $storagePageIds Null to use the storage pages configured for Extbase
     * @return list<int>
     */
    private function resolveStoragePageIds(?array $storagePageIds): array
    {
        if ($storagePageIds === null) {
            $querySettings = $this->createQuery()->getQuerySettings();
            $storagePageIds = $querySettings->getRespectStoragePage() ? $querySettings->getStoragePageIds() : [];
        }

        return array_values(array_filter(array_map('intval', $storagePageIds), static fn (int $pid): bool => $pid > 0));
    }

    /**
     * Converts user wildcard syntax to SQL LIKE pattern.
     *
     * Supported user wildcards:
     * - * => arbitrary number of characters
     * - ? => exactly one arbitrary character
     */
    private function buildSearchPattern(string $searchTerm): string
    {
        $pattern = strtr($searchTerm, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_', '*' => '%', '?' => '_']);

        return strpbrk($searchTerm, '*?') === false ? '%' . $pattern . '%' : $pattern;
    }

    /**
     * Completes a person query and returns the parent uids of all matching people.
     *
     * @return array<int, array{father:int,mother:int}> Indexed by the uid of the person
     */
    private function fetchParentUids(QueryBuilder $queryBuilder): array
    {
        $rows = $queryBuilder
            ->select('p.uid', 'p.father', 'p.mother')
            ->executeQuery()
            ->fetchAllAssociative();

        $parentUids = [];
        foreach ($rows as $row) {
            $parentUids[(int)$row['uid']] = [
                'father' => $this->extractReferenceUid($row['father']),
                'mother' => $this->extractReferenceUid($row['mother']),
            ];
        }

        return $parentUids;
    }

    /**
     * Returns the records of a relation table that connect a person with other people.
     *
     * This uses Extbase queries, because Extbase adds the relation records to the cache tags of the page.
     * The page is rendered again as soon as one of the relations changes.
     *
     * @template T of AbstractEntity
     * @param class-string<T> $relationClassName
     * @return array<int, T> Indexed by the uid of the other person, ordered by uid
     */
    private function findRelations(string $relationClassName, string $leftColumn, string $rightColumn, int $personUid): array
    {
        $references = $this->buildReferences([$personUid]);
        $query = $this->persistenceManager->createQueryForType($relationClassName);
        $query->getQuerySettings()->setRespectStoragePage(false)->setRespectSysLanguage(false);
        $query->matching(
            $query->logicalOr($query->in($leftColumn, $references), $query->in($rightColumn, $references))
        );

        $records = [];
        foreach ($query->execute() as $record) {
            $records[(int)$record->getUid()] = $record;
        }
        if ($records === []) {
            return [];
        }

        // The models do not know both people, so their uids are read from the raw rows.
        $relations = [];
        foreach ($query->execute(true) as $row) {
            $leftUid = $this->extractReferenceUid($row[$leftColumn]);
            $rightUid = $this->extractReferenceUid($row[$rightColumn]);
            $otherUid = $leftUid === $personUid ? $rightUid : $leftUid;
            if ($otherUid > 0 && isset($records[(int)$row['uid']])) {
                $relations[$otherUid] ??= $records[(int)$row['uid']];
            }
        }
        ksort($relations);

        return $relations;
    }

    /**
     * Returns all values a TCA field of type "group" may contain to reference one of the given people.
     *
     * This is the uid, or the uid prefixed with the table name in older records.
     *
     * @param array<int, int> $personUids
     * @return list<string>
     */
    private function buildReferences(array $personUids): array
    {
        $references = [];
        foreach ($personUids as $personUid) {
            $references[] = (string)$personUid;
            $references[] = self::PERSON_TABLE . '_' . $personUid;
        }

        return $references;
    }

    /**
     * Extracts the person uid from a value described in {@see self::buildReferences()}.
     */
    private function extractReferenceUid(mixed $value): int
    {
        $value = (string)$value;
        $prefix = self::PERSON_TABLE . '_';

        return (int)(str_starts_with($value, $prefix) ? substr($value, strlen($prefix)) : $value);
    }
}
