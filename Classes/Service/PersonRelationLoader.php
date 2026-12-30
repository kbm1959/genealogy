<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Domain\Model\Givennames;
use KBM\Genealogy\Domain\Model\Location;
use KBM\Genealogy\Domain\Model\NameSuffixes;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Model\Surnames;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Loads the relations of many people at once.
 *
 * All relations of a person are lazy: Extbase loads them when they are used for the first time, with at
 * least one query per person and relation. That is fine for a single person, but not for a list. This
 * service loads the relations of a whole list with one query per kind of record.
 *
 * It is only an optimization. Without it, templates show the same result, just slower.
 */
final class PersonRelationLoader
{
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';
    private const EVENT_TABLE = 'tx_genealogy_domain_model_event';

    /**
     * Relations that are stored as uid in a column of the person: property => column
     */
    private const REFERENCE_COLUMNS = [
        'birthName' => 'birth_name',
        'birthLocation' => 'birth_location',
        'deathLocation' => 'death_location',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PersistenceManagerInterface $persistenceManager,
        private readonly Context $context
    ) {
    }

    /**
     * Loads the names of the given people and optionally the places and images shown next to them.
     *
     * @param iterable<Person> $people
     */
    public function load(iterable $people, bool $withPlaces = false, bool $withImages = false): void
    {
        // In other languages Extbase has to find the translations of the related records.
        if ((int)$this->context->getPropertyFromAspect('language', 'contentId') !== 0) {
            return;
        }

        $peopleByUid = [];
        foreach ($people as $person) {
            $peopleByUid[(int)$person->getUid()] = $person;
        }
        if ($peopleByUid === []) {
            return;
        }

        $personUids = array_keys($peopleByUid);
        $references = $this->fetchReferences($personUids);

        $this->assignRelations($peopleByUid, Surnames::class, ['birthName' => $references['birthName']]);
        $this->assignRelations($peopleByUid, Givennames::class, ['firstName' => $this->fetchUidsFromMmTable('tx_genealogy_person_givennames_mm', $personUids)]);
        $this->assignRelations($peopleByUid, NameSuffixes::class, ['nameSuffix' => $this->fetchUidsFromMmTable('tx_genealogy_person_namesuffixes_mm', $personUids)]);

        if ($withPlaces) {
            $this->assignRelations($peopleByUid, Location::class, [
                'birthLocation' => $references['birthLocation'],
                'deathLocation' => $references['deathLocation'],
                'livingPlaces' => $this->fetchLivingPlaces($personUids),
            ]);
        }

        if ($withImages) {
            $this->assignRelations($peopleByUid, FileReference::class, ['image' => $this->fetchImageUids($personUids)]);
        }
    }

    /**
     * @param list<int> $personUids
     * @return array<string, array<int, list<int>>> Related uids by property and person uid
     */
    private function fetchReferences(array $personUids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PERSON_TABLE);
        $rows = $queryBuilder
            ->select('uid', ...array_values(self::REFERENCE_COLUMNS))
            ->from(self::PERSON_TABLE)
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER)))
            ->executeQuery()
            ->fetchAllAssociative();

        $references = array_fill_keys(array_keys(self::REFERENCE_COLUMNS), []);
        foreach ($rows as $row) {
            foreach (self::REFERENCE_COLUMNS as $property => $column) {
                // An empty relation is stored as 0.
                $relatedUids = array_filter(GeneralUtility::intExplode(',', (string)$row[$column], true));
                // Same order as if Extbase loads the relation.
                sort($relatedUids);
                $references[$property][(int)$row['uid']] = $relatedUids;
            }
        }

        return $references;
    }

    /**
     * Same result as {@see Person::getLivingPlaces()}.
     *
     * @param list<int> $personUids
     * @return array<int, list<int>> Uids of the places by person uid
     */
    private function fetchLivingPlaces(array $personUids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PERSON_TABLE);
        $rows = $queryBuilder
            ->select('uid AS person', 'city AS place')
            ->from(self::PERSON_TABLE)
            ->where(
                $queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER)),
                $queryBuilder->expr()->eq('address_in_use', 1)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::EVENT_TABLE);
        array_push($rows, ...$queryBuilder
            ->select('person', 'event_location AS place')
            ->from(self::EVENT_TABLE)
            ->where(
                $queryBuilder->expr()->in('person', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER)),
                $queryBuilder->expr()->eq('event_type', $queryBuilder->createNamedParameter(Address::RESIDENCE))
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative());

        $places = [];
        foreach ($rows as $row) {
            $place = (int)$row['place'];
            if ($place > 0 && !in_array($place, $places[(int)$row['person']] ?? [], true)) {
                $places[(int)$row['person']][] = $place;
            }
        }

        return $places;
    }

    /**
     * @param list<int> $personUids
     * @return array<int, list<int>> Related uids by person uid
     */
    private function fetchUidsFromMmTable(string $table, array $personUids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $rows = $queryBuilder
            ->select('uid_local', 'uid_foreign')
            ->from($table)
            ->where($queryBuilder->expr()->in('uid_local', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER)))
            ->orderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $relatedUids = [];
        foreach ($rows as $row) {
            $relatedUids[(int)$row['uid_local']][] = (int)$row['uid_foreign'];
        }

        return $relatedUids;
    }

    /**
     * @param list<int> $personUids
     * @return array<int, list<int>> Uids of the image references by person uid
     */
    private function fetchImageUids(array $personUids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $rows = $queryBuilder
            ->select('uid', 'uid_foreign')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter(self::PERSON_TABLE)),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter('image')),
                $queryBuilder->expr()->in('uid_foreign', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER))
            )
            ->orderBy('sorting_foreign', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $imageUids = [];
        foreach ($rows as $row) {
            $imageUids[(int)$row['uid_foreign']][] = (int)$row['uid'];
        }

        return $imageUids;
    }

    /**
     * Loads all related records of one class with a single query and assigns them to the people.
     *
     * @param array<int, Person> $peopleByUid
     * @param class-string $className
     * @param array<string, array<int, list<int>>> $relatedUids Related uids by property and person uid
     */
    private function assignRelations(array $peopleByUid, string $className, array $relatedUids): void
    {
        $uids = [];
        foreach ($relatedUids as $uidsByPerson) {
            $uids = array_merge($uids, ...$uidsByPerson);
        }
        $records = $this->findRecords($className, array_values(array_unique($uids)));

        foreach ($relatedUids as $property => $uidsByPerson) {
            foreach ($peopleByUid as $personUid => $person) {
                $storage = new ObjectStorage();
                foreach ($uidsByPerson[$personUid] ?? [] as $uid) {
                    // Hidden and deleted records are missing here.
                    if (isset($records[$uid])) {
                        $storage->attach($records[$uid]);
                    }
                }

                // Same steps as in the DataMapper of Extbase, the person must not look modified afterwards.
                $storage->_memorizeCleanState();
                $person->_setProperty($property, $storage);
                $person->_memorizeCleanState($property);
            }
        }
    }

    /**
     * @param class-string $className
     * @param list<int> $uids
     * @return array<int, object> Records indexed by uid
     */
    private function findRecords(string $className, array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $query = $this->persistenceManager->createQueryForType($className);
        $query->getQuerySettings()->setRespectStoragePage(false)->setRespectSysLanguage(false);
        $query->matching($query->in('uid', $uids));

        $records = [];
        foreach ($query->execute() as $record) {
            $records[(int)$record->getUid()] = $record;
        }

        return $records;
    }
}
