<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use KBM\Genealogy\Service\CountryService;
use KBM\Genealogy\UserFuncs\LocationLabelsUserFunc;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Converts between the text editors see and references to places, sources, people and other records
 *
 * A reference is "#" and the uid of the record, or the text for a new record. Several references are separated by line
 * breaks, for example "#12\n#15\nWagner". A "#" at the beginning of a text is removed, so editors can not refer to
 * records that are not suggested to them.
 *
 * A new name, profession, place, source, title, name addition or denomination can be described with further fields. The description belongs to the
 * text with the same label, for example "54411 Hermeskeil (DEU, RP)", see {@see self::findDescriptions()}.
 *
 * Tables are used without the prefix "tx_genealogy_domain_model_".
 */
final class RelatedRecords
{
    public const TABLE_PREFIX = 'tx_genealogy_domain_model_';

    /** Column with the text, and with an abbreviation that is also recognized */
    private const COLUMNS = [
        'titles' => ['title_long', 'title_short'],
        'namesuffixes' => ['name_suffix_long', 'name_suffix_short'],
        'denomination' => ['long_title', 'short_title'],
        'profession' => ['profession', null],
        'source' => ['source', null],
        'surnames' => ['sn_name', null],
        'givennames' => ['gn_name', null],
        'location' => ['city', 'city'],
        'person' => ['label_name', null],
    ];

    /**
     * @var array<string, array{labels:array<int, string>,shortLabels:array<int, string>}> Records by table and folder
     */
    private array $records = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PersonRepository $personRepository,
        private readonly LocationLabelsUserFunc $locationLabels,
        private readonly CountryService $countryService
    ) {
    }

    /**
     * @return list<string>
     */
    public static function split(string $value): array
    {
        return array_values(array_filter(explode("\n", $value), static fn (string $reference): bool => $reference !== ''));
    }

    /**
     * Returns the uid of a reference, or 0 for a new record.
     */
    public static function getUid(string $reference): int
    {
        return preg_match('/^#(\d+)$/', $reference, $matches) === 1 ? (int)$matches[1] : 0;
    }

    /**
     * Converts the value of a database field: "12,15" to "#12\n#15". Missing records are left out.
     */
    public function fromDatabase(string $table, string $value): string
    {
        $references = [];
        foreach (explode(',', $value) as $item) {
            // Older records contain the table name as prefix.
            $uid = preg_match('/(\d+)$/', trim($item), $matches) === 1 ? (int)$matches[1] : 0;
            if ($uid > 0 && $this->findLabel($table, $uid) !== null) {
                $references[] = '#' . $uid;
            }
        }

        return implode("\n", array_unique($references));
    }

    /**
     * Converts the texts of a submitted form to references. Descriptions of new records that no field refers to are emptied.
     *
     * @param array<mixed> $input
     * @param array<string, string> $current Values of all editable fields
     * @param array<int, mixed> $people The people an editor may choose, by uid
     * @return array<mixed>
     */
    public function parseInput(array $input, array $current, int $folder, array $people): array
    {
        $descriptions = $this->findDescriptions($input);
        foreach ($current as $field => $currentValue) {
            $reference = EditableFields::getReference($field);
            if ($reference === null || !isset($input[$field])) {
                continue;
            }
            $texts = array_filter($reference['multiple'] ? (array)$input[$field] : [$input[$field]], is_scalar(...));
            $references = [];
            foreach ($texts as $text) {
                $text = self::normalizeSpaces((string)$text);
                $references[] = $reference['table'] === 'person'
                    ? $this->parsePerson($text, $currentValue, $people)
                    : $this->parseText($reference['table'], $folder, $text, $currentValue, $descriptions);
            }
            $input[$field] = implode("\n", array_unique(array_filter($references, static fn (string $item): bool => $item !== '')));
        }

        return $this->parseDetailTargets($this->removeUnusedDescriptions($input, $folder, $descriptions), $current);
    }

    /**
     * Returns the descriptions of new records by table and label. The label looks like the one the record will have.
     *
     * @param array<mixed> $values Values of the form or of a change by field
     * @return array<string, array<string, array{row:string,values:array<string, string>}>> "row" is the name of the row, for
     *         example "location_new1"
     */
    public function findDescriptions(array $values): array
    {
        $descriptions = [];
        foreach (array_keys(EditableFields::RECORDS) as $table) {
            for ($number = 1; $number <= EditableFields::MAX_NEW_RECORDS; $number++) {
                $row = $table . '_new' . $number;
                $record = EditableFields::getRowDefaults($table);
                foreach ($record as $name => $default) {
                    $value = $values[$row . '_' . $name] ?? $default;
                    $record[$name] = is_scalar($value) ? EditableFields::cleanText((string)$value) : $default;
                }
                $label = $this->buildDescriptionLabel($table, $record);
                if ($label !== '') {
                    $descriptions[$table][$label] ??= ['row' => $row, 'values' => $record];
                }
            }
        }

        return $descriptions;
    }

    /**
     * form-new-records.js builds the same label.
     *
     * @param array<string, string> $record
     */
    private function buildDescriptionLabel(string $table, array $record): string
    {
        $column = self::COLUMNS[$table][0];
        $record[$column] = ltrim(self::normalizeSpaces($record[$column]), '# ');

        return $record[$column] === '' ? '' : $this->buildLabel($table, $record);
    }

    /**
     * The editor may have removed the text of a new record after describing it. The source of a place or name only matters if the place
     * or name is used.
     *
     * @param array<mixed> $input
     * @param array<string, array<string, array{row:string,values:array<string, string>}>> $descriptions
     * @return array<mixed>
     */
    private function removeUnusedDescriptions(array $input, int $folder, array $descriptions): array
    {
        $texts = $sources = [];
        // These fields contain names instead of references, also for existing records.
        $names = [
            'surnames' => [is_string($input[EditableFields::SURNAME] ?? null) ? self::normalizeSpaces($input[EditableFields::SURNAME]) : ''],
            'givennames' => EditableFields::splitGivenNames(
                is_string($input[EditableFields::GIVEN_NAMES] ?? null) ? self::normalizeSpaces($input[EditableFields::GIVEN_NAMES]) : ''
            ),
        ];
        foreach ($names as $table => $namesOfTable) {
            $texts[$table] = array_values(array_filter(
                $namesOfTable,
                fn (string $name): bool => self::getUid($this->parseText($table, $folder, $name, '', $descriptions)) === 0
            ));
        }
        foreach ($input as $field => $value) {
            $reference = EditableFields::getReference((string)$field);
            if ($reference === null || !is_string($value)) {
                continue;
            }
            $row = EditableFields::parseRowField((string)$field);
            if ($row !== null && isset(EditableFields::RECORDS[$row['kind']])) {
                $sources[$row['row']] = self::split($value);
            } else {
                $texts[$reference['table']] = [...$texts[$reference['table']] ?? [], ...self::split($value)];
            }
        }

        $usedRows = [];
        foreach (EditableFields::RECORDS as $table => $fields) {
            foreach ($descriptions[$table] ?? [] as $label => ['row' => $row]) {
                if (in_array((string)$label, $texts[$table] ?? [], true)) {
                    $usedRows[] = $row;
                    $texts['source'] = [...$texts['source'] ?? [], ...$sources[$row] ?? []];
                }
            }
            for ($number = 1; $number <= EditableFields::MAX_NEW_RECORDS; $number++) {
                if (!in_array($table . '_new' . $number, $usedRows, true)) {
                    foreach (EditableFields::getRowDefaults($table) as $name => $default) {
                        $input[$table . '_new' . $number . '_' . $name] = $default;
                    }
                }
            }
        }

        return $input;
    }

    /**
     * Checks the countries and regions of new places.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, string> Message key by field
     */
    public function validateCountries(array $changes): array
    {
        $errors = [];
        foreach ($changes as $field => $change) {
            $type = EditableFields::getRecordFieldType($field);
            if ($change['new'] === '' || ($type !== 'country' && $type !== 'region')) {
                continue;
            }
            $country = (int)($type === 'country' ? $change['new'] : $changes[EditableFields::parseRowField($field)['row'] . '_country']['new'] ?? 0);
            $isValid = $type === 'country'
                ? isset($this->countryService->getCountries()[$country])
                : $this->countryService->isRegionOf((int)$change['new'], $country);
            if (!$isValid) {
                $errors[$field] = 'invalid';
            }
        }

        return $errors;
    }

    /**
     * New source details have one field for what they belong to and the source, for example "birth|Hermeskeil". The source
     * must be one of those in the form, otherwise both values are empty.
     *
     * @param array<mixed> $input
     * @param array<string, string> $current
     * @return array<mixed>
     */
    private function parseDetailTargets(array $input, array $current): array
    {
        foreach (array_keys($current) as $field) {
            $row = EditableFields::parseRowField($field);
            if ($row === null || $row['name'] !== EditableFields::DETAIL_TARGET || ctype_digit($row['uid'])) {
                continue;
            }
            [$target, $text] = [...explode('|', is_string($input[$field] ?? null) ? $input[$field] : '', 2), ''];
            $sourceField = EditableFields::getSourceField($target);
            $sources = array_filter(
                self::split((string)($input[$sourceField] ?? $current[$sourceField] ?? '')),
                fn (string $reference): bool => self::normalizeSpaces($this->getText('source', $reference)) === self::normalizeSpaces($text)
            );
            $input[$field] = $sources === [] ? '' : $target;
            $input[$row['row'] . '_source'] = array_values($sources)[0] ?? '';
        }

        return $input;
    }

    private static function normalizeSpaces(string $text): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', EditableFields::cleanText($text)));
    }

    /**
     * Finds the record for a text. Records the field already contains are preferred, because some texts exist twice.
     *
     * @param array<string, array<string, mixed>> $descriptions See {@see self::findDescriptions()}. Their labels are only compared with
     *        complete labels, not with abbreviations.
     */
    public function parseText(string $table, int $folder, string $text, string $currentValue = '', array $descriptions = []): string
    {
        foreach (self::split($currentValue) as $reference) {
            if ($this->getText($table, $reference) === $text) {
                return $reference;
            }
        }

        $text = trim((string)preg_replace('/^[#\s]+/u', '', $text));
        if ($text === '') {
            return '';
        }
        ['labels' => $labels, 'shortLabels' => $shortLabels] = $this->getRecords($table, $folder);
        $uid = array_search($text, $labels, true);
        if ($uid === false && !isset($descriptions[$table][$text])) {
            $uids = array_keys($shortLabels, $text, true);
            $uid = count($uids) === 1 ? $uids[0] : false;
        }

        return $uid === false ? $text : '#' . $uid;
    }

    /**
     * Returns the text editors see for a reference.
     */
    public function getText(string $table, string $reference): string
    {
        $uid = self::getUid($reference);
        if ($uid === 0) {
            return $reference;
        }
        $label = $this->findLabel($table, $uid) ?? '';

        return $table === 'person' ? self::buildPersonText($uid, $label) : ($label ?: '[' . $uid . ']');
    }

    /**
     * People have their uid in the text, because names are not unique.
     */
    public static function buildPersonText(int $uid, string $label): string
    {
        return trim($label . ' #' . $uid);
    }

    /**
     * Returns the texts of all records of a table as suggestions.
     *
     * @return list<string>
     */
    public function getSuggestions(string $table, int $folder): array
    {
        return array_values(array_unique($this->getRecords($table, $folder)['labels']));
    }

    /**
     * Returns whether the record of a reference still exists.
     */
    public function exists(string $table, int $uid): bool
    {
        return $this->findLabel($table, $uid) !== null;
    }

    /**
     * Returns the fields for a new record.
     *
     * @param array<string, string> $description Values of the description, empty if there is only the text
     * @return array<string, int|string>
     */
    public function buildNewRecord(string $table, string $text, array $description = []): array
    {
        if ($description !== []) {
            if ($table === 'location') {
                return [...$description, 'zip' => (int)$description['zip'], 'country' => (int)$description['country'], 'region' => (int)$description['region']];
            }
            [$column, $shortColumn] = self::COLUMNS[$table];
            if (in_array($table, ['titles', 'namesuffixes'], true) && $description[$shortColumn] === '') {
                $description[$shortColumn] = $description[$column];
            }

            return $description;
        }

        if ($table === 'location') {
            $hasZip = preg_match('/^(\d{4,5}) (.+)$/u', $text, $matches) === 1;

            return ['zip' => $hasZip ? (int)$matches[1] : 0, 'city' => $hasZip ? $matches[2] : $text];
        }

        [$column, $shortColumn] = self::COLUMNS[$table];

        return in_array($table, ['titles', 'namesuffixes'], true) ? [$column => $text, $shortColumn => $text] : [$column => $text];
    }

    /**
     * Returns the folder with all records except for people.
     */
    public static function getDataFolder(int $folder): int
    {
        return (int)(BackendUtility::getPagesTSconfig($folder)['tx_genealogy.']['dataFolder'] ?? 0) ?: $folder;
    }

    /**
     * Checks new parents, partners and related people.
     *
     * @param int $personUid 0 for a new person
     * @param array<string, array{old:string,new:string}> $changes
     * @return array<string, string> Message key by field
     */
    public function validatePeople(int $personUid, int $folder, array $changes): array
    {
        $errors = [];
        $descendants = null;
        foreach ($changes as $field => $change) {
            $uid = self::getUid($change['new']);
            if ($uid === 0 || (EditableFields::getReference($field)['table'] ?? '') !== 'person') {
                continue;
            }
            $person = BackendUtility::getRecord(DataFolderTsConfigListener::PERSON_TABLE, $uid, 'pid,gender,birth_year,mother,father');
            if ($person === null || (int)$person['pid'] !== $folder) {
                $errors[$field] = 'person';
                continue;
            }
            if ($uid === $personUid) {
                $errors[$field] = 'samePerson';
                continue;
            }
            if ($field === EditableFields::PARENT_OF) {
                $error = $this->validateChild($person, $changes);
                if ($error !== '') {
                    $errors[$field] = $error;
                }
                continue;
            }
            if ($field !== 'mother' && $field !== 'father') {
                continue;
            }
            $descendants ??= $this->findDescendants($personUid ?: self::getUid($changes[EditableFields::PARENT_OF]['new'] ?? ''));
            $birthYear = (int)($changes['birth_year']['new'] ?? BackendUtility::getRecord(DataFolderTsConfigListener::PERSON_TABLE, $personUid, 'birth_year')['birth_year'] ?? 0);
            if (isset($descendants[$uid])) {
                $errors[$field] = 'descendant';
            } elseif ($person['gender'] === ($field === 'mother' ? 'm' : 'f')) {
                $errors[$field] = 'gender';
            } elseif ($birthYear > 0 && (int)$person['birth_year'] >= $birthYear) {
                $errors[$field] = 'tooYoung';
            }
        }

        return $errors;
    }

    /**
     * Records created in the meantime are only found after this call.
     */
    public function clearCache(): void
    {
        $this->records = [];
    }

    /**
     * Checks whether a new person can become the father or mother of a child.
     *
     * @param array<string, mixed> $child
     * @param array<string, array{old:string,new:string}> $changes
     */
    private function validateChild(array $child, array $changes): string
    {
        $gender = $changes['gender']['new'] ?? '';
        $birthYear = (int)($changes['birth_year']['new'] ?? 0);

        return match (true) {
            $gender !== 'm' && $gender !== 'f' => 'parentGender',
            $this->fromDatabase('person', (string)$child[self::getParentField($gender)]) !== '' => 'hasParent',
            $birthYear > 0 && (int)$child['birth_year'] > 0 && $birthYear >= (int)$child['birth_year'] => 'childTooOld',
            default => '',
        };
    }

    public static function getParentField(string $gender): string
    {
        return $gender === 'f' ? 'mother' : 'father';
    }

    /**
     * Returns the person and all their descendants.
     *
     * @return array<int, true> By uid
     */
    private function findDescendants(int $personUid): array
    {
        if ($personUid === 0) {
            return [];
        }
        $descendants = [$personUid => true];
        $parents = [$personUid];
        while ($parents !== []) {
            $children = array_diff_key($this->personRepository->findChildrenWithParentUids($parents), $descendants);
            $descendants += array_fill_keys(array_keys($children), true);
            $parents = array_keys($children);
        }

        return $descendants;
    }

    /**
     * @param array<int, mixed> $people
     */
    private function parsePerson(string $text, string $currentValue, array $people): string
    {
        if ($text === '') {
            return '';
        }
        $uid = preg_match('/#(\d+)$/', $text, $matches) === 1 ? (int)$matches[1] : 0;
        if ($uid > 0 && (isset($people[$uid]) || '#' . $uid === $currentValue)) {
            return '#' . $uid;
        }

        // Never return something that looks like a valid reference.
        return '? ' . ltrim($text, '? ');
    }

    /**
     * Reads the label of one record, also from other folders. Returns null if the record does not exist.
     */
    private function findLabel(string $table, int $uid): ?string
    {
        foreach ($this->records as $key => $records) {
            if (str_starts_with($key, $table . ':') && isset($records['labels'][$uid])) {
                return $records['labels'][$uid];
            }
        }
        $record = BackendUtility::getRecord(self::TABLE_PREFIX . $table, $uid);
        if ($record === null) {
            return null;
        }
        $label = $this->buildLabel($table, $record);
        $this->records[$table . ':single']['labels'][$uid] = $label;

        return $label;
    }

    /**
     * @return array{labels:array<int, string>,shortLabels:array<int, string>}
     */
    private function getRecords(string $table, int $folder): array
    {
        $key = $table . ':' . $folder;
        if (isset($this->records[$key])) {
            return $this->records[$key];
        }

        [$column, $shortColumn] = self::COLUMNS[$table];
        $queryBuilder = $this->createQueryBuilder(self::TABLE_PREFIX . $table);
        $rows = $queryBuilder
            ->select('*')
            ->from(self::TABLE_PREFIX . $table)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter(self::getDataFolder($folder), Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('hidden', 0),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )
            ->orderBy($column)
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $records = ['labels' => [], 'shortLabels' => []];
        foreach ($rows as $row) {
            $label = $this->buildLabel($table, $row);
            if ($label !== '') {
                $records['labels'][(int)$row['uid']] = $label;
                $records['shortLabels'][(int)$row['uid']] = $shortColumn === null ? '' : trim((string)$row[$shortColumn]);
            }
        }

        return $this->records[$key] = $records;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function buildLabel(string $table, array $record): string
    {
        $label = (string)$record[self::COLUMNS[$table][0]];
        if ($table === 'location') {
            // Without the zip code and the country, places with the same name could not be distinguished.
            $parameters = ['row' => $record, 'title' => ''];
            $this->locationLabels->getLocationLabels($parameters);
            $label = $parameters['title'];
        }

        return trim((string)preg_replace('/\s+/u', ' ', $label));
    }

    private function createQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder;
    }
}
