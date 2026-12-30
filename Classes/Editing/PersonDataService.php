<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Domain\SourceDetails;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use KBM\Genealogy\Service\EventTypeService;
use KBM\Genealogy\Service\NameTypeService;
use KBM\Genealogy\UserFuncs\EventTypeUserFunc;
use KBM\Genealogy\UserFuncs\NameTypeUserFunc;
use KBM\Genealogy\UserFuncs\SourceDetailUserFunc;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Reads the editable values of a person and saves changes with the DataHandler of TYPO3
 *
 * Names are records of their own. For editors they are plain text: when a change is saved, existing name records are
 * used and missing ones are created. The same applies to places, sources and other records, see {@see RelatedRecords}.
 */
final class PersonDataService
{
    private const PERSON_TABLE = DataFolderTsConfigListener::PERSON_TABLE;
    private const LOCATION_TABLE = RelatedRecords::TABLE_PREFIX . 'location';
    private const NAME_TABLES = [
        EditableFields::SURNAME => ['table' => 'tx_genealogy_domain_model_surnames', 'column' => 'sn_name'],
        EditableFields::GIVEN_NAMES => ['table' => 'tx_genealogy_domain_model_givennames', 'column' => 'gn_name'],
    ];

    /** Titles and name additions are connected in tables of their own, ordered by "sorting" */
    private const MM_TABLES = [
        'title' => 'tx_genealogy_person_titles_mm',
        'name_suffix' => 'tx_genealogy_person_namesuffixes_mm',
    ];
    /** Partnerships and relations contain both people, "field" is the field of the person with these records */
    private const ROW_TABLES = [
        EditableFields::MARRIAGE => [
            'table' => 'tx_genealogy_domain_model_marriage',
            'self' => 'self',
            'other' => 'spouse',
            'field' => 'partners',
        ],
        EditableFields::RELATION => [
            'table' => 'tx_genealogy_domain_model_furtherrelation',
            'self' => 'rself',
            'other' => 'relation',
            'field' => 'relation',
        ],
    ];

    /** Records that belong to a person or a partnership, "field" is the field of the owner with these records */
    private const CHILD_TABLES = [
        EditableFields::EVENT => ['table' => RelatedRecords::TABLE_PREFIX . 'event', 'field' => 'events'],
        EditableFields::NAME => ['table' => RelatedRecords::TABLE_PREFIX . 'furthername', 'field' => 'further_names'],
    ];

    public const MAX_PHOTOS = 25;
    private const METADATA_TABLE = 'sys_file_metadata';

    /**
     * @var list<File>
     */
    private array $importedPhotos = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly LanguageServiceFactory $languageServiceFactory,
        private readonly PersistenceManagerInterface $persistenceManager,
        private readonly RelatedRecords $relatedRecords,
        private readonly PhotoUploads $photoUploads,
        private readonly EventTypeService $eventTypeService,
        private readonly EventTypeUserFunc $eventTypeUserFunc,
        private readonly NameTypeService $nameTypeService,
        private readonly NameTypeUserFunc $nameTypeUserFunc,
        private readonly SourceDetailUserFunc $sourceDetailUserFunc
    ) {
    }

    /**
     * Returns the values of all editable fields, or null if the person does not exist.
     *
     * The result also contains empty fields for new partnerships, relations, events, further names and source details.
     *
     * @return array<string, string>|null
     */
    public function getValues(int $personUid): ?array
    {
        $mmFields = array_keys(self::MM_TABLES);
        $queryBuilder = $this->createQueryBuilder(self::PERSON_TABLE);
        $row = $queryBuilder
            ->select(...EditableFields::getPlainFields(), ...array_diff(EditableFields::getReferenceFields(), $mmFields))
            ->from(self::PERSON_TABLE)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            return null;
        }
        foreach ($mmFields as $field) {
            $row[$field] = implode(',', $this->findMmUids($personUid, $field));
        }

        $values = [
            EditableFields::GIVEN_NAMES => implode(', ', $this->getNameRecords($personUid, EditableFields::GIVEN_NAMES)),
            EditableFields::SURNAME => implode(', ', $this->getNameRecords($personUid, EditableFields::SURNAME)),
            ...$this->convertRow($row),
            ...$this->getRowValues($personUid, EditableFields::MARRIAGE),
            ...$this->getRowValues($personUid, EditableFields::RELATION),
            ...$this->getChildValues(EditableFields::EVENT, 'person', $personUid),
            ...$this->getChildValues(EditableFields::NAME, 'person', $personUid),
            ...$this->getPhotoValues($personUid),
        ];

        return [...$values, ...$this->getDetailValues($personUid, $values), ...$this->getDescriptionValues()];
    }

    /**
     * Returns empty fields for the descriptions of new places, sources and other records.
     *
     * @return array<string, string>
     */
    private function getDescriptionValues(): array
    {
        $values = [];
        foreach (array_keys(EditableFields::RECORDS) as $table) {
            for ($number = 1; $number <= EditableFields::MAX_NEW_RECORDS; $number++) {
                foreach (EditableFields::getRowDefaults($table) as $name => $value) {
                    $values[$table . '_new' . $number . '_' . $name] = $value;
                }
            }
        }

        return $values;
    }

    /**
     * Returns the values of all fields for a new person.
     *
     * @return array<string, string>
     */
    public function getDefaultValues(): array
    {
        $values = [EditableFields::GIVEN_NAMES => '', EditableFields::SURNAME => '', EditableFields::PARENT_OF => ''];
        foreach ([...EditableFields::getPlainFields(), ...EditableFields::getReferenceFields()] as $field) {
            $values[$field] = in_array($field, ['address_in_use', 'deceased'], true) || EditableFields::getEvent($field) !== '' ? '0' : '';
        }

        return [
            ...$values,
            ...$this->getRowValues(0, EditableFields::MARRIAGE),
            ...$this->getRowValues(0, EditableFields::RELATION),
            ...$this->getChildValues(EditableFields::EVENT, 'person', 0),
            ...$this->getChildValues(EditableFields::NAME, 'person', 0),
            ...$this->getDetailValues(0, []),
            ...$this->getPhotoValues(0),
            ...$this->getDescriptionValues(),
        ];
    }

    /**
     * Returns the photos of a person, without hidden ones unless requested.
     *
     * Title, description, alternative text and date belong to the file, so they are the same for all people with this
     * photo. Only the texts can have another value for a single person, which is possible in the backend.
     *
     * @return array<int, array<string, mixed>> By uid of the file reference. "metadata" is the uid of the texts of the file,
     *         "own" are the names of the texts that differ for this person     */
    public function findPhotos(int $personUid, bool $includeHidden = false): array
    {
        if ($personUid === 0) {
            return [];
        }
        $queryBuilder = $this->createQueryBuilder('sys_file_reference');
        $rows = $queryBuilder
            ->select(
                'reference.uid',
                'file.name',
                'metadata.uid AS metadata',
                'metadata.title',
                'metadata.description',
                'metadata.alternative',
                'metadata.' . PhotoDate::FIELD . ' AS ' . EditableFields::PHOTO_DATE,
                'reference.title AS own_title',
                'reference.description AS own_description',
                'reference.alternative AS own_alternative'
            )
            ->from('sys_file_reference', 'reference')
            ->join('reference', 'sys_file', 'file', 'file.uid = reference.uid_local')
            ->leftJoin('reference', 'sys_file_metadata', 'metadata', 'metadata.file = file.uid AND metadata.sys_language_uid = 0 AND metadata.t3ver_wsid = 0')
            ->where(
                $queryBuilder->expr()->eq('reference.tablenames', $queryBuilder->createNamedParameter(self::PERSON_TABLE)),
                $queryBuilder->expr()->eq('reference.fieldname', $queryBuilder->createNamedParameter('image')),
                $queryBuilder->expr()->eq('reference.uid_foreign', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('reference.hidden', $includeHidden ? [0, 1] : [0])
            )
            ->orderBy('reference.sorting_foreign')
            ->addOrderBy('reference.uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $photos = [];
        foreach ($rows as $row) {
            $ownTexts = array_filter(
                ['title' => $row['own_title'], 'description' => $row['own_description'], 'alternative' => $row['own_alternative']],
                static fn (mixed $text): bool => $text !== null
            );
            $photos[(int)$row['uid']] = [...$row, ...$ownTexts, 'own' => array_keys($ownTexts)];
        }

        return $photos;
    }

    /**
     * Returns the name of the file of a photo, even if the photo was removed from the person by now.
     */
    public function findPhotoName(int $uid): string
    {
        $reference = BackendUtility::getRecord('sys_file_reference', $uid, 'uid_local', '', false);

        return (string)(BackendUtility::getRecord('sys_file', (int)($reference['uid_local'] ?? 0), 'name')['name'] ?? '');
    }

    /**
     * Returns the partnerships or relations of a person with the uid of the other person.
     *
     * @return array<int, int> Uid of the other person by uid of the partnership or relation
     */
    public function findOtherPeople(int $personUid, string $kind): array
    {
        return array_map(
            fn (array $record): int => $this->getOtherPerson($personUid, $kind, $record),
            $this->findRowRecords($personUid, $kind)
        );
    }

    /**
     * Returns the other person of a partnership or relation, even if it is deleted by now.
     */
    public function findOtherPerson(int $personUid, string $kind, int $uid): int
    {
        $record = BackendUtility::getRecord(self::ROW_TABLES[$kind]['table'], $uid, '*', '', false);

        return $record === null ? 0 : $this->getOtherPerson($personUid, $kind, $record);
    }

    /**
     * Returns the events or further names of a person or a partnership in the order of the backend form.
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     * @param 'person'|'marriage' $owner
     * @return array<int, array<string, mixed>> Records by uid
     */
    private function findChildRecords(string $kind, string $owner, int $ownerUid, bool $includeHidden = false): array
    {
        if ($ownerUid === 0) {
            return [];
        }
        $table = self::CHILD_TABLES[$kind]['table'];
        $queryBuilder = $this->createQueryBuilder($table);
        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq($owner, $queryBuilder->createNamedParameter($ownerUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('hidden', $includeHidden ? [0, 1] : [0]),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_column($rows, null, 'uid');
    }

    /**
     * Returns a title like "Profession: Teacher, 1920 – 1935, Trier" or "Also known as: Johann Muster", even if the record is
     * deleted by now.
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     */
    public function findTitle(string $kind, int $uid): string
    {
        $table = self::CHILD_TABLES[$kind]['table'];
        $parameters = ['table' => $table, 'row' => BackendUtility::getRecord($table, $uid, '*', '', false) ?? [], 'title' => ''];
        if ($kind === EditableFields::NAME) {
            $this->nameTypeUserFunc->buildRecordTitle($parameters);
        } else {
            $this->eventTypeUserFunc->buildRecordTitle($parameters);
        }

        return $parameters['title'] ?: '[' . $uid . ']';
    }

    /**
     * Returns a text like "Hermeskeil, 174/67", even if the source details are deleted by now.
     */
    public function findDetailText(int $uid): string
    {
        $record = BackendUtility::getRecord(SourceDetails::TABLE, $uid, '*', '', false) ?? [];

        return $this->sourceDetailUserFunc->buildText($record) ?: '[' . $uid . ']';
    }

    /**
     * Returns what source details belong to, even if they are deleted by now.
     *
     * @return string See {@see EditableFields::DETAIL_TARGET}, empty if it is unknown
     */
    public function findDetailTarget(int $uid): string
    {
        return $this->buildDetailTarget(BackendUtility::getRecord(SourceDetails::TABLE, $uid, '*', '', false) ?? []);
    }

    /**
     * @param array<string, mixed> $record
     */
    private function buildDetailTarget(array $record): string
    {
        [$table, $uid] = SourceDetails::findRecord($record);
        $marriage = (int)($record['marriage'] ?? 0) > 0 ? EditableFields::MARRIAGE . '_' . $record['marriage'] . '_' : '';

        return match ($table) {
            '' => '',
            'event' => $marriage . EditableFields::EVENT . '_' . $uid,
            'furthername' => EditableFields::NAME . '_' . $uid,
            default => $marriage . $record['fact'],
        };
    }

    /**
     * Checks whether the types of new and changed events and further names exist.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, string> Message key by field
     */
    public function validateTypes(int $folder, array $changes): array
    {
        $errors = [];
        foreach ($changes as $field => $change) {
            $row = EditableFields::parseRowField($field);
            if ($row === null || $change['new'] === '') {
                continue;
            }
            if ($row['name'] === EditableFields::NAME_TYPE && !isset($this->nameTypeService->getTypes($folder)[$change['new']])) {
                $errors[$field] = 'nameType';
            }
            if ($row['name'] !== EditableFields::EVENT_TYPE) {
                continue;
            }
            $kind = $row['kind'] === EditableFields::COUPLE_EVENT ? EventTypeService::COUPLE : EventTypeService::PERSON;
            if (!isset($this->eventTypeService->getTypes($folder, $kind)[$change['new']])) {
                $errors[$field] = 'eventType';
            }
        }

        return $errors;
    }

    /**
     * Returns the names in a change that do not exist yet.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, list<string>> Names by field
     */
    private function findNewNames(int $personUid, int $folder, array $changes): array
    {
        $newNames = [];
        foreach (array_intersect_key($changes, self::NAME_TABLES) as $field => $change) {
            $newNames[$field] = array_keys(array_filter(
                $this->resolveNames($personUid, $folder, $field, $change['new']),
                static fn (int $uid): bool => $uid === 0
            ));
        }

        return array_filter($newNames);
    }

    /**
     * Returns the records in a change that do not exist yet and will be created.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, list<string>> Texts by table (without prefix)
     */
    public function findNewRecords(int $personUid, int $folder, array $changes): array
    {
        $newRecords = [];
        foreach ($this->findNewNames($personUid, $folder, $changes) as $field => $names) {
            $newRecords[$field === EditableFields::SURNAME ? 'surnames' : 'givennames'] = array_map(strval(...), $names);
        }
        $descriptions = $this->relatedRecords->findDescriptions($this->getNewValues($changes));
        foreach ($changes as $field => $change) {
            $table = EditableFields::getReference($field)['table'] ?? 'person';
            if ($table === 'person') {
                continue;
            }
            foreach (RelatedRecords::split($change['new']) as $reference) {
                if (RelatedRecords::getUid($reference) === 0 && RelatedRecords::getUid($this->relatedRecords->parseText($table, $folder, $reference, '', $descriptions)) === 0) {
                    $newRecords[$table][] = $reference;
                }
            }
        }

        return array_map(static fn (array $texts): array => array_values(array_unique($texts)), $newRecords);
    }

    /**
     * Returns the described records that exist by now, for example because another proposal with the same place was accepted.
     * The existing record is used, and the description gets lost.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, list<string>> Labels by table (without prefix)
     */
    public function findExistingDescriptions(int $folder, array $changes): array
    {
        $labels = [];
        $descriptions = $this->relatedRecords->findDescriptions($this->getNewValues($changes));
        foreach ($descriptions as $table => $descriptionsOfTable) {
            foreach (array_keys($descriptionsOfTable) as $label) {
                if (RelatedRecords::getUid($this->relatedRecords->parseText($table, $folder, (string)$label, '', $descriptions)) > 0) {
                    $labels[$table][] = (string)$label;
                }
            }
        }

        return $labels;
    }

    /**
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, string>
     */
    private function getNewValues(array $changes): array
    {
        return array_map(static fn (array $change): string => $change['new'], $changes);
    }

    /**
     * Saves the new values of a change.
     *
     * Call this in a transaction and roll it back if there are errors, because DataHandler saves the rest.
     *
     * Photos are copied to their final folder. If the transaction is rolled back, call {@see self::discardPhotos()} before.
     *
     * @param int $personUid 0 to create a new person
     * @param array<string, array{old:string,new:string}> $changes
     */
    public function save(int $personUid, int $folder, array $changes, BackendUserAuthentication $user): SaveResult
    {
        // Something may have changed since the proposal was checked.
        $this->relatedRecords->clearCache();
        $errors = [
            ...$this->relatedRecords->validatePeople($personUid, $folder, $changes),
            ...$this->validateTypes($folder, $changes),
            ...$this->relatedRecords->validateCountries($changes),
        ];
        if ($errors !== []) {
            return new SaveResult(array_map(
                static fn (string $field, string $error): string => sprintf('%s (%s)', $error, $field),
                array_keys($errors),
                array_values($errors)
            ));
        }

        $personId = $personUid ?: 'NEW' . md5(self::PERSON_TABLE);
        $descriptions = $this->relatedRecords->findDescriptions($this->getNewValues($changes));
        $newRecords = [];
        $record = $personUid === 0 ? ['pid' => $folder, 'sys_language_uid' => 0] : [];
        $rows = [];
        $events = [];
        $furtherNames = [];
        $sourceDetails = [];
        $children = [];
        $photoOrder = $changes[EditableFields::PHOTO_ORDER]['new'] ?? '';
        if ($photoOrder !== '') {
            $rows[EditableFields::PHOTO] = [];
        }
        $plainFields = EditableFields::getPlainFields();
        foreach ($changes as $field => $change) {
            $row = EditableFields::parseRowField($field);
            $reference = EditableFields::getReference($field);
            if (isset(EditableFields::RECORDS[$row['kind'] ?? ''])) {
                // Described records are created as soon as another field refers to them.
                continue;
            }
            if ($field === EditableFields::PARENT_OF) {
                $children[RelatedRecords::getUid($change['new'])] = [RelatedRecords::getParentField($changes['gender']['new'] ?? '') => $personId];
                continue;
            }
            if (isset(self::NAME_TABLES[$field])) {
                $value = $this->saveNames($personUid, $folder, $field, $change['new'], $descriptions, $newRecords, $errors);
            } elseif ($reference !== null) {
                $value = $this->saveReferences($reference['table'], $folder, $change['new'], $descriptions, $newRecords, $errors);
            } elseif ($row !== null || in_array($field, $plainFields, true)) {
                $value = $change['new'];
            } else {
                continue;
            }

            if ($row === null) {
                $record[$field] = $value;
            } elseif (EditableFields::isEventKind($row['kind'])) {
                $events[$row['parent']][$row['uid']][$row['name']] = $value;
            } elseif ($row['kind'] === EditableFields::NAME) {
                $furtherNames[$row['uid']][$row['name']] = $value;
            } elseif ($row['kind'] === EditableFields::SOURCE_DETAIL) {
                $sourceDetails[$row['uid']][$row['name']] = $value;
            } else {
                $rows[$row['kind']][$row['uid']][$row['name']] = $value;
            }
        }

        $data = $newRecords;
        $commands = [];
        foreach ($rows as $kind => $rowsOfKind) {
            if ($kind === EditableFields::PHOTO) {
                $this->savePhotos($personUid, $folder, $rowsOfKind, $photoOrder, $data, $commands, $record, $errors);
                continue;
            }
            $this->saveRows($personUid, $folder, $kind, $rowsOfKind, $data, $commands, $record, $errors);
        }
        foreach ($events as $marriage => $eventRows) {
            $this->saveChildRecords(EditableFields::EVENT, $personUid, $folder, (string)$marriage, $eventRows, $data, $commands, $record, $errors);
        }
        if ($furtherNames !== []) {
            $this->saveChildRecords(EditableFields::NAME, $personUid, $folder, '', $furtherNames, $data, $commands, $record, $errors);
        }
        if ($sourceDetails !== []) {
            $this->saveDetails($personUid, $folder, $sourceDetails, $data, $commands, $record, $errors);
        }
        if ($errors !== []) {
            return new SaveResult(array_values($errors));
        }
        // Everything the person refers to has to be saved before the person.
        $data[self::PERSON_TABLE] = [$personId => $record] + array_filter($children, static fn (int $uid): bool => $uid > 0, ARRAY_FILTER_USE_KEY);
        $missingPermissions = $this->findMissingPermissions($data, $user);
        if ($missingPermissions !== []) {
            return new SaveResult([sprintf('You are not allowed to edit these fields: %s', implode(', ', $missingPermissions))]);
        }

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, $commands, $user);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        $this->saveCountries($newRecords[self::LOCATION_TABLE] ?? [], $dataHandler->substNEWwithIDs);
        $this->relatedRecords->clearCache();

        $errors = array_values($dataHandler->errorLog);
        $savedUid = $personUid ?: (int)($dataHandler->substNEWwithIDs[$personId] ?? 0);

        return new SaveResult($savedUid === 0 && $errors === [] ? ['The person could not be created.'] : $errors, $savedUid);
    }

    /**
     * Saves changes of a website user, for whom there is no backend user.
     *
     * DataHandler and its hooks need a backend user. It only exists during this call, and what can be saved is limited
     * by {@see EditableFields}. The change log contains the website user.
     *
     * @param int $personUid 0 to create a new person
     * @param array<string, array{old:string,new:string}> $changes
     */
    public function saveAsWebsiteUser(int $personUid, int $folder, array $changes): SaveResult
    {
        $previousUser = $GLOBALS['BE_USER'] ?? null;
        $previousLanguageService = $GLOBALS['LANG'] ?? null;

        $user = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $user->user = ['uid' => 0, 'username' => '_genealogy_', 'admin' => 1, 'lang' => 'default'];
        $user->workspace = 0;
        // The website has already loaded the person. Without this, the label of the record would be built from the old names.
        $this->persistenceManager->clearState();
        try {
            $GLOBALS['BE_USER'] = $user;
            $GLOBALS['LANG'] = $this->languageServiceFactory->createFromUserPreferences($user);

            return $this->save($personUid, $folder, $changes, $user);
        } finally {
            $GLOBALS['BE_USER'] = $previousUser;
            $GLOBALS['LANG'] = $previousLanguageService;
        }
    }

    /**
     * Finds the records for names. Names the person already has keep their record, because some names exist twice.
     *
     * @return array<string|int, int> Uid by name, 0 if there is no such record
     */
    private function resolveNames(int $personUid, int $folder, string $field, string $value): array
    {
        $currentNames = array_flip($this->getNameRecords($personUid, $field));
        $names = $field === EditableFields::SURNAME ? array_filter([$value]) : EditableFields::splitGivenNames($value);

        $uids = [];
        foreach ($names as $name) {
            $uids[$name] = $currentNames[$name] ?? $this->findName($folder, $field, $name);
        }

        return $uids;
    }

    private function findName(int $folder, string $field, string $name): int
    {
        ['table' => $table, 'column' => $column] = self::NAME_TABLES[$field];
        $queryBuilder = $this->createQueryBuilder($table);
        $rows = $queryBuilder
            ->select('uid', $column)
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter(RelatedRecords::getDataFolder($folder), Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('hidden', 0),
                $queryBuilder->expr()->eq($column, $queryBuilder->createNamedParameter($name))
            )
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllKeyValue();

        // For the database, "Schön" and "Schon" are the same.
        return (int)array_search($name, array_map(trim(...), $rows), true);
    }

    /**
     * @return array<int, string> Names of the person by uid of the name record
     */
    private function getNameRecords(int $personUid, string $field): array
    {
        ['table' => $table, 'column' => $column] = self::NAME_TABLES[$field];
        $queryBuilder = $this->createQueryBuilder($table);
        $queryBuilder->select('name.uid', 'name.' . $column)->from($table, 'name');
        if ($field === EditableFields::SURNAME) {
            $queryBuilder
                ->join('name', self::PERSON_TABLE, 'person', 'person.birth_name = name.uid')
                ->where($queryBuilder->expr()->eq('person.uid', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)));
        } else {
            $queryBuilder
                ->join('name', 'tx_genealogy_person_givennames_mm', 'mm', 'mm.uid_foreign = name.uid')
                ->where($queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)))
                ->orderBy('mm.sorting');
        }

        return array_map(static fn (mixed $name): string => trim((string)$name), $queryBuilder->executeQuery()->fetchAllKeyValue());
    }

    /**
     * DataHandler replaces an empty country and region with the default values, but the editor may only have entered a name, or a
     * country without regions.
     *
     * @param array<string, array<string, int|string>> $locations New places by temporary id
     * @param array<string, int> $uids Uids by temporary id
     */
    private function saveCountries(array $locations, array $uids): void
    {
        foreach (array_intersect_key($locations, $uids) as $id => $location) {
            $this->connectionPool->getConnectionForTable(self::LOCATION_TABLE)
                ->update(self::LOCATION_TABLE, ['country' => $location['country'] ?? 0, 'region' => $location['region'] ?? 0], ['uid' => $uids[$id]]);
        }
    }

    /**
     * Finds fields the backend user may not edit. DataHandler would skip them without an error, so an accepted change
     * would be saved only partly.
     *
     * @param array<string, array<string|int, array<string, mixed>>> $data
     * @return list<string> For example "tx_genealogy_domain_model_person:mother"
     */
    private function findMissingPermissions(array $data, BackendUserAuthentication $user): array
    {
        if ($user->isAdmin()) {
            return [];
        }

        $missing = [];
        foreach ($data as $table => $records) {
            foreach (array_keys(array_merge(...array_values($records))) as $field) {
                if (
                    $field !== 'sys_language_uid'
                    && ($GLOBALS['TCA'][$table]['columns'][$field]['exclude'] ?? false)
                    && !$user->check('non_exclude_fields', $table . ':' . $field)
                ) {
                    $missing[] = $table . ':' . $field;
                }
            }
        }

        return $missing;
    }

    /**
     * Creates missing names and returns the value for the person record.
     *
     * @param array<string, array<string, array{row:string,values:array<string, string>}>> $descriptions See {@see RelatedRecords::findDescriptions()}
     * @param array<string, array<string, array<string, int|string>>> $newRecords
     * @param array<string, string> $errors
     */
    private function saveNames(int $personUid, int $folder, string $field, string $value, array $descriptions, array &$newRecords, array &$errors): string
    {
        $table = $field === EditableFields::SURNAME ? 'surnames' : 'givennames';
        $uids = [];
        foreach ($this->resolveNames($personUid, $folder, $field, $value) as $name => $uid) {
            $uids[] = $uid
                ?: $this->addNewRecord($table, $folder, (string)$name, $this->buildDescription($table, $folder, (string)$name, $descriptions, $newRecords, $errors), $newRecords);
        }

        return implode(',', $uids);
    }

    /**
     * Creates missing records and returns the value for the field with the references.
     *
     * @param array<string, array<string, array{row:string,values:array<string, string>}>> $descriptions See {@see RelatedRecords::findDescriptions()}
     * @param array<string, array<string, array<string, int|string>>> $newRecords
     * @param array<string, string> $errors
     */
    private function saveReferences(string $table, int $folder, string $value, array $descriptions, array &$newRecords, array &$errors): string
    {
        $uids = [];
        foreach (RelatedRecords::split($value) as $reference) {
            $uid = RelatedRecords::getUid($reference);
            if ($uid > 0 && !$this->relatedRecords->exists($table, $uid)) {
                $errors[$table . $uid] = sprintf('The record %s:%d does not exist any more.', $table, $uid);
            }
            $uids[] = $uid
                ?: RelatedRecords::getUid($this->relatedRecords->parseText($table, $folder, $reference, '', $descriptions))
                ?: $this->addNewRecord($table, $folder, $reference, $this->buildDescription($table, $folder, $reference, $descriptions, $newRecords, $errors), $newRecords);
        }

        return implode(',', array_unique($uids));
    }

    /**
     * Returns the description of a new record with the uid of its source, or an empty array.
     *
     * @param array<string, array<string, array{row:string,values:array<string, string>}>> $descriptions
     * @param array<string, array<string, array<string, int|string>>> $newRecords
     * @param array<string, string> $errors
     * @return array<string, string>
     */
    private function buildDescription(string $table, int $folder, string $text, array $descriptions, array &$newRecords, array &$errors): array
    {
        $values = $descriptions[$table][$text]['values'] ?? [];
        foreach ($values as $name => $value) {
            if ($value !== '' && EditableFields::RECORDS[$table][$name][0] === 'source') {
                $values[$name] = $this->saveReferences('source', $folder, $value, $descriptions, $newRecords, $errors);
            }
        }

        return $values;
    }

    /**
     * The same new text in several fields results in one record.
     *
     * @param array<string, string> $description Empty if there is only the text
     * @param array<string, array<string, array<string, int|string>>> $newRecords
     */
    private function addNewRecord(string $table, int $folder, string $text, array $description, array &$newRecords): string
    {
        $id = 'NEW' . md5($table . $text);
        $newRecords[RelatedRecords::TABLE_PREFIX . $table][$id] = [
            'pid' => RelatedRecords::getDataFolder($folder),
            // TYPO3 checks the permission for the language of a new record.
            'sys_language_uid' => 0,
            ...$this->relatedRecords->buildNewRecord($table, $text, $description),
        ];

        return $id;
    }

    /**
     * Adds the changes of partnerships or relations to the data for DataHandler.
     *
     * @param array<string|int, array<string, string>> $rows
     * @param array<string, mixed> $data
     * @param array<string, mixed> $commands
     * @param array<string, string> $record Fields of the person
     * @param array<string, string> $errors
     */
    private function saveRows(int $personUid, int $folder, string $kind, array $rows, array &$data, array &$commands, array &$record, array &$errors): void
    {
        ['table' => $table, 'self' => $selfColumn, 'other' => $otherColumn, 'field' => $personField] = self::ROW_TABLES[$kind];
        $existingUids = array_keys($this->findRowRecords($personUid, $kind));
        $remainingUids = $existingUids;
        foreach ($rows as $uid => $values) {
            $isNew = !ctype_digit((string)$uid);
            if (!$isNew && !in_array((int)$uid, $existingUids, true)) {
                $errors[$table . $uid] = sprintf('The record %s:%d does not exist any more.', $kind, $uid);
                continue;
            }
            if (($values[EditableFields::ROW_DELETE] ?? '0') === '1') {
                $commands[$table][(int)$uid]['delete'] = 1;
                $remainingUids = array_diff($remainingUids, [(int)$uid]);
                continue;
            }
            $otherPerson = $values[EditableFields::ROW_PERSON] ?? '';
            unset($values[EditableFields::ROW_DELETE], $values[EditableFields::ROW_PERSON]);
            if ($isNew) {
                $uid = $this->buildNewRowId($kind, (string)$uid);
                $values = ['pid' => RelatedRecords::getDataFolder($folder), 'sys_language_uid' => 0, $otherColumn => $otherPerson, ...$values];
                if ($personUid > 0) {
                    // For a new person, DataHandler adds the uid.
                    $values[$selfColumn] = $personUid;
                }
                $remainingUids[] = $uid;
            }
            $data[$table][$uid] = $values;
        }
        // DataHandler updates the order and the number of the records.
        $record[$personField] = implode(',', $remainingUids);
    }

    /**
     * Adds the changes of events or further names to the data for DataHandler.
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     * @param string $marriage For example "marriage_12" or "marriage_new1", empty for records of the person
     * @param array<string|int, array<string, string>> $rows
     * @param array<string, mixed> $data
     * @param array<string, mixed> $commands
     * @param array<string, string> $record Fields of the person
     * @param array<string, string> $errors
     */
    private function saveChildRecords(string $kind, int $personUid, int $folder, string $marriage, array $rows, array &$data, array &$commands, array &$record, array &$errors): void
    {
        ['table' => $table, 'field' => $ownerField] = self::CHILD_TABLES[$kind];
        $marriageTable = self::ROW_TABLES[EditableFields::MARRIAGE]['table'];
        $marriageUid = $marriage === '' ? '' : substr($marriage, strlen(EditableFields::MARRIAGE . '_'));
        $marriageId = ctype_digit($marriageUid) ? (int)$marriageUid : $this->buildNewRowId(EditableFields::MARRIAGE, $marriageUid);
        if (
            $marriage !== ''
            && (is_int($marriageId) ? !isset($this->findRowRecords($personUid, EditableFields::MARRIAGE)[$marriageId]) : !isset($data[$marriageTable][$marriageId]))
        ) {
            $errors[$marriage] = sprintf('The record %s:%s does not exist any more.', EditableFields::MARRIAGE, $marriageUid);
            return;
        }

        $existingUids = array_keys($marriage === ''
            ? $this->findChildRecords($kind, 'person', $personUid, includeHidden: true)
            : $this->findChildRecords($kind, 'marriage', is_int($marriageId) ? $marriageId : 0, includeHidden: true));
        $remainingUids = $existingUids;
        foreach ($rows as $uid => $values) {
            $isNew = !ctype_digit((string)$uid);
            if (!$isNew && !in_array((int)$uid, $existingUids, true)) {
                $errors[$kind . $uid] = sprintf('The record %s:%d does not exist any more.', $kind, $uid);
                continue;
            }
            if (($values[EditableFields::ROW_DELETE] ?? '0') === '1') {
                $commands[$table][(int)$uid]['delete'] = 1;
                $remainingUids = array_diff($remainingUids, [(int)$uid]);
                continue;
            }
            unset($values[EditableFields::ROW_DELETE]);
            if ($isNew) {
                $uid = $this->buildNewRowId($marriage . $kind, (string)$uid);
                $values = ['pid' => RelatedRecords::getDataFolder($folder), 'sys_language_uid' => 0, ...$values];
                $remainingUids[] = $uid;
            }
            $data[$table][$uid] = $values;
        }

        // DataHandler connects new records and updates the order and the number of the records.
        if ($marriage === '') {
            $record[$ownerField] = implode(',', $remainingUids);
        } else {
            $data[$marriageTable][$marriageId][$ownerField] = implode(',', $remainingUids);
        }
    }

    /**
     * Adds the changes of source details to the data for DataHandler. {@see \KBM\Genealogy\Backend\SourceDetailsHook} adds
     * the sources to the lists of sources.
     *
     * @param array<string|int, array<string, string>> $rows
     * @param array<string, mixed> $data
     * @param array<string, mixed> $commands
     * @param array<string, string> $record Fields of the person
     * @param array<string, string> $errors
     */
    private function saveDetails(int $personUid, int $folder, array $rows, array &$data, array &$commands, array &$record, array &$errors): void
    {
        $values = $personUid === 0 ? [] : $this->getValues($personUid) ?? [];
        $targets = EditableFields::findDetailTargets($values);
        $ownerUids = $this->findDetailOwners($personUid, $values);
        $existingRecords = $this->findDetailRecords($ownerUids);
        // Uids by owner and its uid, including hidden source details
        $remainingUids = [];
        foreach ($this->findDetailRecords($ownerUids, includeHidden: true) as $uid => $detail) {
            foreach (SourceDetails::OWNERS as $owner) {
                if ((int)$detail[$owner] > 0) {
                    $remainingUids[$owner][(int)$detail[$owner]][$uid] = $uid;
                }
            }
        }

        $changedOwners = [];
        foreach ($rows as $uid => $rowValues) {
            $target = $rowValues[EditableFields::DETAIL_TARGET] ?? '';
            unset($rowValues[EditableFields::DETAIL_TARGET]);
            if (ctype_digit((string)$uid)) {
                if (!isset($existingRecords[$uid])) {
                    $errors['detail' . $uid] = sprintf('The source details %d do not exist any more.', $uid);
                } elseif (($rowValues[EditableFields::ROW_DELETE] ?? '0') === '1') {
                    $commands[SourceDetails::TABLE][(int)$uid]['delete'] = 1;
                    foreach (SourceDetails::OWNERS as $owner) {
                        $ownerUid = (int)$existingRecords[$uid][$owner];
                        if ($ownerUid > 0) {
                            unset($remainingUids[$owner][$ownerUid][$uid]);
                            $changedOwners[$owner][$ownerUid] = true;
                        }
                    }
                } else {
                    unset($rowValues[EditableFields::ROW_DELETE]);
                    $data[SourceDetails::TABLE][(int)$uid] = $rowValues;
                }
                continue;
            }

            if (!in_array($target, $targets, true)) {
                $errors['detail' . $uid] = sprintf('The record %s for the source details does not exist any more.', $target);
                continue;
            }
            [$owner, $ownerUid, $fact] = $this->parseDetailTarget($target, $personUid);
            $id = $this->buildNewRowId(EditableFields::SOURCE_DETAIL, (string)$uid);
            $data[SourceDetails::TABLE][$id] = [
                'pid' => RelatedRecords::getDataFolder($folder),
                'sys_language_uid' => 0,
                ...$fact,
                ...$rowValues,
            ];
            $remainingUids[$owner][$ownerUid][$id] = $id;
            $changedOwners[$owner][$ownerUid] = true;
        }

        // DataHandler connects new records and updates the order and the number of the records.
        foreach ($changedOwners as $owner => $uids) {
            foreach (array_keys($uids) as $uid) {
                $list = implode(',', $remainingUids[$owner][$uid] ?? []);
                if ($owner === 'person') {
                    $record[SourceDetails::FIELD] = $list;
                } else {
                    $data[RelatedRecords::TABLE_PREFIX . $owner][$uid][SourceDetails::FIELD] = $list;
                }
            }
        }
    }

    /**
     * @param string $target See {@see EditableFields::DETAIL_TARGET}
     * @return array{string, int, array<string, string|int>} Table of the owner (without prefix), its uid and the columns with the fact
     */
    private function parseDetailTarget(string $target, int $personUid): array
    {
        preg_match('/^(?:marriage_(\d+)_)?(?:(event|name)_(\d+)|([a-z]+))$/', $target, $matches);
        $fact = match ($matches[2] ?? '') {
            'event' => ['event' => (int)$matches[3]],
            'name' => ['furthername' => (int)$matches[3]],
            default => ['fact' => $matches[4] ?? ''],
        };

        return ($matches[1] ?? '') === '' ? ['person', $personUid, $fact] : ['marriage', (int)$matches[1], $fact];
    }

    /**
     * @param string $row Name of the new row like "new1"
     */
    private function buildNewRowId(string $kind, string $row): string
    {
        return 'NEW' . md5($kind . $row);
    }

    /**
     * Deletes the photos copied by {@see self::save()}. Call this before the transaction is rolled back.
     */
    public function discardPhotos(): void
    {
        foreach ($this->importedPhotos as $photo) {
            $this->photoUploads->discard($photo);
        }
        $this->importedPhotos = [];
    }

    /**
     * Adds the changes of photos to the data for DataHandler.
     *
     * @param array<string|int, array<string, string>> $rows
     * @param string $order New order, empty if it stays the same
     * @param array<string, mixed> $data
     * @param array<string, mixed> $commands
     * @param array<string, string> $record Fields of the person
     * @param array<string, string> $errors
     */
    private function savePhotos(int $personUid, int $folder, array $rows, string $order, array &$data, array &$commands, array &$record, array &$errors): void
    {
        $photos = $this->findPhotos($personUid);
        $existingUids = array_keys($photos);
        $references = array_keys($this->findPhotos($personUid, includeHidden: true));
        $newPhotos = [];
        $changedPhotos = [];
        foreach ($rows as $uid => $values) {
            if (!ctype_digit((string)$uid)) {
                $newPhotos[$uid] = $values;
            } elseif (!in_array((int)$uid, $existingUids, true)) {
                $errors['photo' . $uid] = sprintf('The photo %d does not exist any more.', $uid);
            } elseif (($values[EditableFields::ROW_DELETE] ?? '0') === '1') {
                // This only removes the photo from the person. The file is kept, because others may use it.
                $commands['sys_file_reference'][(int)$uid]['delete'] = 1;
                $references = array_diff($references, [(int)$uid]);
            } elseif ((int)$photos[$uid]['metadata'] === 0) {
                $errors['photo' . $uid] = sprintf('The file of the photo %d has no metadata. Please open and save it in the file list.', $uid);
            } else {
                $changedPhotos[(int)$uid] = $this->convertPhotoTexts($values);
            }
        }
        if (count($references) + count($newPhotos) > self::MAX_PHOTOS) {
            $errors['photos'] = sprintf('A person can not have more than %d photos.', self::MAX_PHOTOS);
        }
        if ($errors !== []) {
            return;
        }

        foreach ($changedPhotos as $uid => $texts) {
            $data[self::METADATA_TABLE][(int)$photos[$uid]['metadata']] = $texts;
            // The new texts would not be visible if the person had their own ones.
            $ownTexts = array_intersect($photos[$uid]['own'], array_keys($texts));
            if ($ownTexts !== []) {
                $data['sys_file_reference'][$uid] = array_fill_keys($ownTexts, null);
            }
        }

        $this->importedPhotos = [];
        $newIds = [];
        foreach ($newPhotos as $uid => $values) {
            $file = $this->photoUploads->import($values[EditableFields::ROW_FILE] ?? '', $folder);
            $this->importedPhotos[] = $file;
            $id = 'NEW' . md5('photo' . $uid);
            $data['sys_file_reference'][$id] = [
                'pid' => $folder,
                'sys_language_uid' => 0,
                'uid_local' => $file->getUid(),
            ];
            $data[self::METADATA_TABLE][(int)$file->getMetaData()->offsetGet('uid')] = $this->convertPhotoTexts($values);
            $newIds[$uid] = $id;
        }
        // DataHandler saves the photos in this order.
        $photos = EditableFields::sortPhotos(array_map(strval(...), [...$references, ...array_keys($newIds)]), $order);
        $record['image'] = implode(',', array_map(static fn (string $photo): string => $newIds[$photo] ?? $photo, $photos));
    }

    /**
     * Returns the texts of a photo with the names of the database fields.
     *
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function convertPhotoTexts(array $values): array
    {
        $texts = array_intersect_key($values, EditableFields::getRowDefaults(EditableFields::PHOTO));
        if (isset($texts[EditableFields::PHOTO_DATE])) {
            $texts[PhotoDate::FIELD] = $texts[EditableFields::PHOTO_DATE];
            unset($texts[EditableFields::PHOTO_DATE]);
        }

        return $texts;
    }

    /**
     * @return array<string, string>
     */
    private function getPhotoValues(int $personUid): array
    {
        $photos = $this->findPhotos($personUid);
        $values = [EditableFields::PHOTO_ORDER => implode(',', array_keys($photos))];
        foreach ($photos as $uid => $photo) {
            foreach (array_keys(EditableFields::getRowDefaults(EditableFields::PHOTO)) as $name) {
                $values['photo_' . $uid . '_' . $name] = str_replace("\r\n", "\n", trim((string)$photo[$name]));
            }
            $values['photo_' . $uid . '_' . EditableFields::ROW_DELETE] = '0';
        }
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $values['photo_new' . $number . '_' . EditableFields::ROW_FILE] = '';
            foreach (EditableFields::getRowDefaults(EditableFields::PHOTO) as $name => $value) {
                $values['photo_new' . $number . '_' . $name] = $value;
            }
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private function getRowValues(int $personUid, string $kind): array
    {
        $defaults = EditableFields::getRowDefaults($kind);
        $values = [];
        foreach ($this->findRowRecords($personUid, $kind) as $uid => $record) {
            $prefix = $kind . '_' . $uid . '_';
            foreach (array_intersect_key($record, $defaults) as $name => $value) {
                $values[$prefix . $name] = $value;
            }
            $values[$prefix . EditableFields::ROW_DELETE] = '0';
            if ($kind === EditableFields::MARRIAGE) {
                $values += $this->getChildValues(EditableFields::EVENT, $kind, $uid, $prefix);
            }
        }
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $values[$kind . '_new' . $number . '_' . EditableFields::ROW_PERSON] = '';
            foreach ($defaults as $name => $value) {
                $values[$kind . '_new' . $number . '_' . $name] = $value;
            }
            if ($kind === EditableFields::MARRIAGE) {
                $values += $this->getChildValues(EditableFields::EVENT, $kind, 0, $kind . '_new' . $number . '_');
            }
        }

        return $this->convertRow($values);
    }

    /**
     * Returns the values of the events or further names of a person or a partnership, and empty fields for new ones.
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     * @param 'person'|'marriage' $owner
     * @param string $prefix Empty or the partnership, for example "marriage_12_"
     * @return array<string, string>
     */
    private function getChildValues(string $kind, string $owner, int $ownerUid, string $prefix = ''): array
    {
        $defaults = EditableFields::getRowDefaults($kind);
        $values = [];
        foreach ($this->findChildRecords($kind, $owner, $ownerUid) as $uid => $record) {
            $row = $prefix . $kind . '_' . $uid . '_';
            foreach (array_keys($defaults) as $name) {
                $values[$row . $name] = $record[$name];
            }
            $values[$row . EditableFields::ROW_DELETE] = '0';
        }
        $newRows = match (true) {
            $kind === EditableFields::NAME => EditableFields::MAX_NEW_NAMES,
            $prefix === '' => EditableFields::MAX_NEW_ROWS,
            default => EditableFields::MAX_NEW_COUPLE_EVENTS,
        };
        for ($number = 1; $number <= $newRows; $number++) {
            foreach ($defaults as $name => $value) {
                $values[$prefix . $kind . '_new' . $number . '_' . $name] = $value;
            }
        }

        // The values of a partnership are converted together with the partnership.
        return $prefix === '' ? $this->convertRow($values) : $values;
    }

    /**
     * Returns the values of the source details of a person, its partnerships, events and further names, and empty fields
     * for new ones.
     *
     * @param array<string, string> $values Values of the partnerships, events and further names
     * @return array<string, string>
     */
    private function getDetailValues(int $personUid, array $values): array
    {
        $owners = $this->findDetailOwners($personUid, $values);
        $records = $this->findDetailRecords($owners);
        $positions = array_flip(EditableFields::findDetailTargets($values));
        $targets = array_filter(
            array_map($this->buildDetailTarget(...), $records),
            static fn (string $target): bool => isset($positions[$target])
        );
        uasort($targets, static fn (string $first, string $second): int => $positions[$first] <=> $positions[$second]);

        $defaults = EditableFields::getRowDefaults(EditableFields::SOURCE_DETAIL);
        $detailValues = [];
        foreach ($targets as $uid => $target) {
            $row = EditableFields::SOURCE_DETAIL . '_' . $uid . '_';
            foreach (array_keys($defaults) as $name) {
                $detailValues[$row . $name] = $name === EditableFields::DETAIL_TARGET ? $target : $records[$uid][$name];
            }
            $detailValues[$row . EditableFields::ROW_DELETE] = '0';
        }
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            foreach ($defaults as $name => $value) {
                $detailValues[EditableFields::SOURCE_DETAIL . '_new' . $number . '_' . $name] = $value;
            }
        }

        return $this->convertRow($detailValues);
    }

    /**
     * @param array<string, string> $values Values of the partnerships
     * @return array<string, list<int>> Uids by table (without prefix)
     */
    private function findDetailOwners(int $personUid, array $values): array
    {
        $owners = $personUid === 0 ? [] : ['person' => [$personUid]];
        foreach (array_keys($values) as $field) {
            $row = EditableFields::parseRowField($field);
            if ($row !== null && $row['kind'] === EditableFields::MARRIAGE && $row['name'] === EditableFields::ROW_DELETE) {
                $owners['marriage'][] = (int)$row['uid'];
            }
        }

        return $owners;
    }

    /**
     * @param array<string, list<int>> $owners See {@see self::findDetailOwners()}
     * @return array<int, array<string, mixed>> By uid
     */
    private function findDetailRecords(array $owners, bool $includeHidden = false): array
    {
        if ($owners === []) {
            return [];
        }
        $queryBuilder = $this->createQueryBuilder(SourceDetails::TABLE);
        $conditions = [];
        foreach ($owners as $owner => $uids) {
            $conditions[] = $queryBuilder->expr()->in($owner, $uids);
        }
        $records = $queryBuilder
            ->select('*')
            ->from(SourceDetails::TABLE)
            ->where(
                $queryBuilder->expr()->or(...$conditions),
                $queryBuilder->expr()->in('hidden', $includeHidden ? [0, 1] : [0]),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_column($records, null, 'uid');
    }

    /**
     * @return array<int, array<string, mixed>> By uid
     */
    private function findRowRecords(int $personUid, string $kind): array
    {
        if ($personUid === 0) {
            return [];
        }
        ['table' => $table, 'self' => $selfColumn, 'other' => $otherColumn] = self::ROW_TABLES[$kind];
        $queryBuilder = $this->createQueryBuilder($table);
        $references = $queryBuilder->createNamedParameter([(string)$personUid, self::PERSON_TABLE . '_' . $personUid], ArrayParameterType::STRING);
        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->in($selfColumn, $references),
                    $queryBuilder->expr()->in($otherColumn, $references)
                ),
                $queryBuilder->expr()->eq('hidden', 0),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_column($rows, null, 'uid');
    }

    /**
     * @param array<string, mixed> $record
     */
    private function getOtherPerson(int $personUid, string $kind, array $record): int
    {
        ['self' => $selfColumn, 'other' => $otherColumn] = self::ROW_TABLES[$kind];
        [$self, $other] = array_map(
            static fn (mixed $value): int => preg_match('/(\d+)$/', (string)$value, $matches) === 1 ? (int)$matches[1] : 0,
            [$record[$selfColumn], $record[$otherColumn]]
        );

        return $self === $personUid ? $other : $self;
    }

    /**
     * Converts the values of database fields to the values of the form.
     *
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    private function convertRow(array $row): array
    {
        $values = [];
        foreach ($row as $field => $value) {
            $reference = EditableFields::getReference($field);
            $value = str_replace("\r\n", "\n", trim((string)$value));
            $values[$field] = $reference === null ? $value : $this->relatedRecords->fromDatabase($reference['table'], $value);
        }

        return $values;
    }

    /**
     * @return list<int>
     */
    private function findMmUids(int $personUid, string $field): array
    {
        $queryBuilder = $this->createQueryBuilder(self::MM_TABLES[$field]);

        return $queryBuilder
            ->select('uid_foreign')
            ->from(self::MM_TABLES[$field])
            ->where($queryBuilder->expr()->eq('uid_local', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)))
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchFirstColumn();
    }

    private function createQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder;
    }
}
