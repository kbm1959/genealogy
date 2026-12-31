<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Domain\SourceDetails;
use KBM\Genealogy\Service\EventTypeService;

/**
 * The fields that can be edited on the website, and the checks for submitted values
 *
 * This is the only list of allowed fields: everything else in a request is ignored.
 *
 * All values are strings, numbers included. Names are plain text, given names are separated by commas, see
 * {@see PersonDataService}. References to other records are explained in {@see RelatedRecords}.
 *
 * Partnerships, further relations, events, further names, source details and photos are records of their own ("rows"). Their fields have a prefix with
 * the kind and the uid of the record, for example "marriage_12_married". New records have "new1", "new2" and so on
 * instead of the uid. Events of a couple are part of the partnership: "marriage_12_event_new1_event_type".
 *
 * New names, professions, places, sources, titles, name additions and denominations can be described with all their fields, for example
 * "location_new1_city". These rows belong to the text of a new entry in another field, see
 * {@see RelatedRecords::findDescriptions()}. There are none for existing records, which are not editable on the website.
 */
final class EditableFields
{
    public const EVENTS = ['birth', 'baptism', 'death', 'burial'];
    public const EVENT_PARTS = ['day', 'month', 'year', 'precision', 'day_two', 'month_two', 'year_two'];
    public const GENDERS = ['f', 'm', 'd', 'u'];
    /** Types of the main wedding, see {@see EventTypeService::WEDDINGS} for a further one */
    public const MARRIAGE_TYPE = 'marriage_type';
    public const MARRIAGE_TYPES = ['', 'civil', 'church'];
    public const PRECISIONS = ['0', '1', '2', '3', '4', '5', '6', '7'];

    public const GIVEN_NAMES = 'first_name';
    public const SURNAME = 'birth_name';
    /** The given name a person is called by, always one of the given names */
    public const CALL_NAME = 'call_name';

    public const MARRIAGE = 'marriage';
    public const RELATION = 'relation';
    public const PHOTO = 'photo';
    /** Event of the person */
    public const EVENT = 'event';
    /** Event of a couple */
    public const COUPLE_EVENT = 'marriage_event';
    /** Further name of the person */
    public const NAME = 'name';
    /** Details of a source, they can belong to the person, a partnership, an event or a further name */
    public const SOURCE_DETAIL = 'detail';
    /** Uids of the file references and names of new photos like "new1", separated by commas */
    public const PHOTO_ORDER = 'photo_order';
    /** Number of partnerships, relations and photos that can be added with one form */
    public const MAX_NEW_ROWS = 5;
    /** Number of events that can be added to each partnership with one form */
    public const MAX_NEW_COUPLE_EVENTS = 2;
    /** Number of further names that can be added with one form */
    public const MAX_NEW_NAMES = 3;
    /** The other person of a partnership or relation, only editable for new ones */
    public const ROW_PERSON = 'person';
    /** Name of an uploaded photo, see {@see PhotoUploads} */
    public const ROW_FILE = 'file';
    public const ROW_DELETE = 'delete';
    /** Type of an event, see {@see \KBM\Genealogy\Service\EventTypeService} */
    public const EVENT_TYPE = 'event_type';
    /** Type of a further name, see {@see \KBM\Genealogy\Service\NameTypeService} */
    public const NAME_TYPE = 'name_type';
    /**
     * What source details belong to: a fact of the person like "birth", a fact of a partnership like "marriage_12_divorce",
     * or an event or further name like "event_5" or "marriage_12_event_6". It can only be chosen for new details, together
     * with one of its sources, see {@see RelatedRecords::parseInput()}.
     */
    public const DETAIL_TARGET = 'target';
    /** Date of a photo, see {@see PhotoDate} */
    public const PHOTO_DATE = 'date';
    /** Only for new people: the child whose father or mother is the new person */
    public const PARENT_OF = 'parent_of';

    /** Number of new records of each table that can be described with one form */
    public const MAX_NEW_RECORDS = 5;
    /**
     * Fields for the description of new records by table (without prefix): type, maximum number of characters and whether the
     * field is required. The first required field is the name. Tables with a field of the type "source" have to come before the
     * sources.
     */
    public const RECORDS = [
        'surnames' => [
            'sn_name' => ['personName', self::MAX_NAME_LENGTH, true],
            'sn_comment' => ['text', 100, false],
            'sn_source' => ['source', 200, false],
        ],
        'givennames' => [
            'gn_name' => ['personName', self::MAX_NAME_LENGTH, true],
            'gn_comment' => ['text', 100, false],
            'gn_source' => ['source', 200, false],
        ],
        'profession' => [
            'profession' => ['name', 200, true],
            'p_comment' => ['text', 5000, false],
        ],
        'location' => [
            'zip' => ['zip', 9, false],
            'city' => ['name', 100, true],
            'country' => ['country', 10, true],
            'region' => ['region', 10, false],
            'latitude' => ['coordinate', 20, false],
            'longitude' => ['coordinate', 20, false],
            'location_link' => ['link', 1000, false],
            'lo_comment' => ['text', 100, false],
            'lo_source' => ['source', 200, false],
        ],
        'source' => [
            'source' => ['name', 200, true],
            'author' => ['line', 255, false],
            'publication' => ['line', 1000, false],
            'archive' => ['line', 255, false],
            'call_number' => ['line', 255, false],
            'source_link' => ['link', 1000, false],
            's_comment' => ['text', 5000, false],
        ],
        'titles' => [
            'title_long' => ['name', 200, true],
            'title_short' => ['line', 200, false],
            'is_nobility' => ['flag', 1, false],
            'title_comment' => ['text', 5000, false],
        ],
        'namesuffixes' => [
            'name_suffix_long' => ['name', 200, true],
            'name_suffix_short' => ['line', 200, false],
            'name_suffix_comment' => ['text', 5000, false],
        ],
        'denomination' => [
            'long_title' => ['name', 200, true],
            'short_title' => ['line', 200, false],
            'd_comment' => ['text', 5000, false],
        ],
    ];

    /** Table (without prefix) and whether several records are possible */
    private const PERSON_REFERENCES = [
        'title' => ['titles', true],
        'name_suffix' => ['namesuffixes', true],
        'profession' => ['profession', true],
        'city' => ['location', false],
        'birth_name_source' => ['source', true],
        'birth_location' => ['location', false],
        'birth_source' => ['source', true],
        'denomination' => ['denomination', false],
        'baptism_location' => ['location', false],
        'baptism_source' => ['source', true],
        'mother' => ['person', false],
        'father' => ['person', false],
        'death_location' => ['location', false],
        'death_source' => ['source', true],
        'burial_location' => ['location', false],
        'burial_source' => ['source', true],
    ];
    private const ROW_REFERENCES = [
        self::ROW_PERSON => ['person', false],
        'm_marriage_name' => ['surnames', false],
        'f_marriage_name' => ['surnames', false],
        'marriage_location' => ['location', false],
        'marriage_source' => ['source', true],
        'divorce_location' => ['location', false],
        'divorce_source' => ['source', true],
        'event_location' => ['location', false],
        'event_source' => ['source', true],
        'name_source' => ['source', true],
        // Source details
        'source' => ['source', false],
        // Sources with further explanations about new places and names
        'lo_source' => ['source', false],
        'sn_source' => ['source', false],
        'gn_source' => ['source', false],
    ];

    /** "between" and "timespan" have a second date */
    private const PRECISIONS_WITH_SECOND_DATE = ['3', '7'];
    private const FLAGS = ['address_in_use', 'deceased', 'married', 'divorced', 'is_nobility', self::ROW_DELETE];

    /** Maximum number of characters */
    private const TEXTS = [
        self::CALL_NAME => 100,
        'nickname' => 100,
        'death_reason' => 2000,
        'education' => 5000,
        'source_general' => 5000,
        'comment' => 10000,
        'address' => 1000,
        'address_zip' => 20,
        'address_latitude' => 20,
        'address_longitude' => 20,
        'phone' => 100,
        'mobile' => 100,
        'email' => 255,
    ];
    private const ROW_TEXTS = [
        'm_comment' => 5000,
        'r_comment' => 5000,
        'title' => 200,
        'description' => 1000,
        'alternative' => 1000,
        'event_name' => 100,
        'event_text' => 255,
        'given_names' => 255,
        'surname' => 255,
        'page' => 255,
        'quote' => 5000,
        'source_link' => 1000,
        'comment' => 5000,
    ];
    private const MAX_NAME_LENGTH = 100;
    private const MAX_REFERENCE_LENGTH = 200;
    private const MAX_NAMES = 10;

    /**
     * Returns the fields of the person that contain plain values, without names and references.
     *
     * @return list<string>
     */
    public static function getPlainFields(): array
    {
        $fields = ['gender', 'address_in_use', 'deceased', ...array_keys(self::TEXTS)];
        foreach (self::EVENTS as $event) {
            $fields = [...$fields, ...self::getEventFields($event)];
        }

        return $fields;
    }

    /**
     * @return list<string>
     */
    public static function getReferenceFields(): array
    {
        return array_keys(self::PERSON_REFERENCES);
    }

    /**
     * Returns the fields of a partnership, relation, event, further name, photo or source details with their value for a new record.
     *
     * The other person, the uploaded photo and the mark for deleting are not part of the result.
     *
     * @return array<string, string>
     */
    public static function getRowDefaults(string $kind): array
    {
        if (isset(self::RECORDS[$kind])) {
            return array_map(static fn (array $configuration): string => $configuration[0] === 'flag' ? '0' : '', self::RECORDS[$kind]);
        }

        if ($kind === self::RELATION) {
            return ['r_comment' => ''];
        }
        if ($kind === self::PHOTO) {
            return ['title' => '', 'description' => '', 'alternative' => '', self::PHOTO_DATE => ''];
        }

        if ($kind === self::NAME) {
            return [self::NAME_TYPE => '', 'given_names' => '', 'surname' => '', 'name_source' => '', 'comment' => ''];
        }

        if ($kind === self::SOURCE_DETAIL) {
            return [self::DETAIL_TARGET => '', 'source' => '', 'page' => '', 'quote' => '', 'source_link' => '', 'comment' => ''];
        }

        if (self::isEventKind($kind)) {
            return [
                self::EVENT_TYPE => '',
                'event_name' => '',
                'event_text' => '',
                ...array_fill_keys(self::getEventFields('event'), '0'),
                'event_location' => '',
                'event_source' => '',
                'comment' => '',
            ];
        }

        $dates = array_fill_keys([...self::getEventFields('marriage'), ...self::getEventFields('divorce')], '0');
        $references = ['m_marriage_name', 'f_marriage_name', 'marriage_location', 'marriage_source', 'divorce_location', 'divorce_source'];

        return ['married' => '0', self::MARRIAGE_TYPE => '', 'divorced' => '0', 'm_comment' => '', ...$dates, ...array_fill_keys($references, '')];
    }

    public static function isEventKind(string $kind): bool
    {
        return $kind === self::EVENT || $kind === self::COUPLE_EVENT;
    }

    /**
     * @return list<string>
     */
    public static function getEventFields(string $event): array
    {
        return array_map(static fn (string $part): string => $event . '_' . $part, self::EVENT_PARTS);
    }

    /**
     * Returns the event a date field belongs to, for example "birth" or "marriage_12_divorce", or an empty string.
     */
    public static function getEvent(string $field): string
    {
        return preg_match('/^(.+)_(day|month|year|precision)(_two)?$/', $field, $matches) === 1 ? $matches[1] : '';
    }

    /**
     * Splits the field of a partnership, relation, event, further name, photo, source details or the description of a new record.
     *
     * @return array{kind:string,uid:string,name:string,row:string,parent:string}|null Null for the fields of the person.
     *         "parent" is the partnership of an event, for example "marriage_12", otherwise it is empty.
     */
    public static function parseRowField(string $field): ?array
    {
        if (preg_match('/^((marriage_(?:\d+|new\d+))_event_(\d+|new\d+))_(.+)$/', $field, $matches) === 1) {
            return ['kind' => self::COUPLE_EVENT, 'uid' => $matches[3], 'name' => $matches[4], 'row' => $matches[1], 'parent' => $matches[2]];
        }

        if (preg_match('/^((' . implode('|', array_keys(self::RECORDS)) . ')_(new\d+))_(.+)$/', $field, $matches) === 1) {
            return ['kind' => $matches[2], 'uid' => $matches[3], 'name' => $matches[4], 'row' => $matches[1], 'parent' => ''];
        }

        return preg_match('/^((marriage|relation|photo|event|name|detail)_(\d+|new\d+))_(.+)$/', $field, $matches) === 1
            ? ['kind' => $matches[2], 'uid' => $matches[3], 'name' => $matches[4], 'row' => $matches[1], 'parent' => '']
            : null;
    }

    /**
     * Returns what new source details can belong to: everything in the form except for new records and records that get
     * deleted.
     *
     * @param array<string, string> $values
     * @return list<string> See {@see self::DETAIL_TARGET}
     */
    public static function findDetailTargets(array $values): array
    {
        // Those of the person come first.
        $targets = array_keys(SourceDetails::LISTS['person']);
        $partnerTargets = [];
        foreach ($values as $field => $isDeleted) {
            $row = self::parseRowField($field);
            if (
                $row === null || $row['name'] !== self::ROW_DELETE || $isDeleted === '1'
                || ($values[$row['parent'] . '_' . self::ROW_DELETE] ?? '0') === '1'
            ) {
                continue;
            }
            if ($row['kind'] === self::MARRIAGE) {
                foreach (array_keys(SourceDetails::LISTS['marriage']) as $fact) {
                    $partnerTargets[] = $row['row'] . '_' . $fact;
                }
            } elseif ($row['kind'] === self::COUPLE_EVENT) {
                $partnerTargets[] = $row['row'];
            } elseif ($row['kind'] === self::NAME || $row['kind'] === self::EVENT) {
                $targets[] = $row['row'];
            }
        }

        return [...$targets, ...$partnerTargets];
    }

    /**
     * Returns the field with the list of sources, for example "marriage_12_event_5_event_source".
     *
     * @param string $target See {@see self::DETAIL_TARGET}
     */
    public static function getSourceField(string $target): string
    {
        $row = self::parseRowField($target . '_' . self::ROW_DELETE);
        if ($row !== null && $row['kind'] !== self::MARRIAGE) {
            return $target . '_' . SourceDetails::LISTS[$row['kind'] === self::NAME ? 'furthername' : 'event'][''];
        }

        return SourceDetails::LISTS['person'][$target] ?? $target . '_source';
    }

    /**
     * Returns the table (without prefix) a field refers to and whether several records are possible.
     *
     * @return array{table:string,multiple:bool}|null
     */
    public static function getReference(string $field): ?array
    {
        if ($field === self::PARENT_OF) {
            return ['table' => 'person', 'multiple' => false];
        }
        $row = self::parseRowField($field);
        if ($row !== null && isset(self::RECORDS[$row['kind']]) && (self::RECORDS[$row['kind']][$row['name']][0] ?? '') !== 'source') {
            return null;
        }
        $reference = $row === null ? self::PERSON_REFERENCES[$field] ?? null : self::ROW_REFERENCES[$row['name']] ?? null;

        return $reference === null ? null : ['table' => $reference[0], 'multiple' => $reference[1]];
    }

    /**
     * Checks submitted values and returns those that differ from the current ones.
     *
     * If one part of a date changes, the result contains the complete date. Unchanged values are not checked, because
     * existing data does not have to follow the rules.
     *
     * @param array<mixed> $input References already converted with {@see RelatedRecords::parseInput()}
     * @param array<string, string> $current Values of all editable fields
     * @param array<mixed> $original Values the form was opened with. Fields the user did not touch get the current value,
     *        otherwise they would undo changes made by others in the meantime.
     * @return array{values:array<string, string>,changes:array<string, array{old:string,new:string}>,errors:array<string, string>}
     *         values: all fields for showing the form again, errors: message key by field or event
     */
    public static function process(array $input, array $current, array $original): array
    {
        $events = array_values(array_unique(array_filter(array_map(self::getEvent(...), array_keys($current)))));
        $values = $current;
        foreach ($current as $field => $currentValue) {
            if (!isset($input[$field]) || !is_scalar($input[$field])) {
                continue;
            }
            $row = self::parseRowField($field);
            if ($row !== null && $row['kind'] === self::SOURCE_DETAIL && in_array($row['name'], [self::DETAIL_TARGET, 'source'], true) && ctype_digit($row['uid'])) {
                // The form does not have these fields for existing source details.
                continue;
            }
            $value = self::normalize($field, (string)$input[$field]);
            $originalValue = is_string($original[$field] ?? null) ? $original[$field] : $currentValue;
            // Existing values may contain spaces that get lost in the form, this is not a change.
            if ($value !== self::normalize($field, $originalValue) && $value !== self::normalize($field, $currentValue)) {
                $values[$field] = $value;
            }
        }
        foreach ($events as $event) {
            if (!in_array($values[$event . '_precision'], self::PRECISIONS_WITH_SECOND_DATE, true)) {
                foreach (['day_two', 'month_two', 'year_two'] as $part) {
                    // Old second dates without a matching precision stay as they are.
                    if ($values[$event . '_precision'] !== $current[$event . '_precision'] || $current[$event . '_' . $part] === '0') {
                        $values[$event . '_' . $part] = '0';
                    }
                }
            }
        }

        $values = self::removeEventNames($values, $current);
        $values = self::completeAlternativeTexts($values, $current);
        $values[self::PHOTO_ORDER] = self::normalizePhotoOrder($values, $current[self::PHOTO_ORDER]);

        $changedFields = array_keys(array_filter(
            $values,
            static function (string $value, string $field) use ($current, $values): bool {
                $row = self::parseRowField($field);
                // The other fields of a partnership and its events do not matter if it gets deleted.
                $isDeleted = $row !== null && (
                    ($row['name'] !== self::ROW_DELETE && ($values[$row['row'] . '_' . self::ROW_DELETE] ?? '0') === '1')
                    || ($values[$row['parent'] . '_' . self::ROW_DELETE] ?? '0') === '1'
                );

                return $value !== $current[$field] && !$isDeleted;
            },
            ARRAY_FILTER_USE_BOTH
        ));
        $detailTargets = self::findDetailTargets($values);
        $changedEvents = array_values(array_intersect($events, array_map(self::getEvent(...), $changedFields)));

        $errors = [];
        foreach ($changedFields as $field) {
            $error = self::validateField($field, $values[$field]);
            if ($error !== '') {
                $errors[$field] = $error;
            }
            $row = self::parseRowField($field);
            if ($row === null) {
                continue;
            }
            if ($row['parent'] !== '' && ($values[$row['parent'] . '_' . self::ROW_PERSON] ?? null) === '') {
                // Event of a new partnership
                $errors[$row['parent'] . '_' . self::ROW_PERSON] = 'required';
            }
            // Existing records do not have the fields for the person and the file. Without a file, nothing else matters.
            $requiredFields = match (true) {
                $row['kind'] === self::PHOTO => [self::ROW_FILE => 'photoRequired', 'title' => 'titleRequired'],
                self::isEventKind($row['kind']) => [self::EVENT_TYPE => 'eventType'],
                $row['kind'] === self::NAME => [self::NAME_TYPE => 'nameType'],
                $row['kind'] === self::SOURCE_DETAIL => [self::DETAIL_TARGET => 'detailTarget', 'source' => 'detailSource'],
                isset(self::RECORDS[$row['kind']]) => array_map(
                    static fn (array $configuration): string => $configuration[0] === 'country' ? 'countryRequired' : 'entryName',
                    array_filter(self::RECORDS[$row['kind']], static fn (array $configuration): bool => $configuration[2])
                ),
                default => [self::ROW_PERSON => 'required'],
            };
            foreach ($requiredFields as $name => $message) {
                if (($values[$row['row'] . '_' . $name] ?? null) === '' && ($values[$row['row'] . '_' . self::ROW_DELETE] ?? '0') !== '1') {
                    $errors[$row['row'] . '_' . $name] = $message;
                    break;
                }
            }
            if ($row['kind'] === 'location' && ($values[$row['row'] . '_latitude'] === '') !== ($values[$row['row'] . '_longitude'] === '')) {
                $errors[$row['row'] . ($values[$row['row'] . '_latitude'] === '' ? '_latitude' : '_longitude')] ??= 'coordinatePair';
            }
            if (
                $row['kind'] === self::NAME && $values[$row['row'] . '_given_names'] === '' && $values[$row['row'] . '_surname'] === ''
                && ($values[$row['row'] . '_' . self::ROW_DELETE] ?? '0') !== '1'
            ) {
                $errors[$row['row'] . '_given_names'] = 'furtherNameRequired';
            }
            if ($row['kind'] === self::SOURCE_DETAIL && !ctype_digit($row['uid'])) {
                $target = $row['row'] . '_' . self::DETAIL_TARGET;
                if ($values[$target] !== '' && !in_array($values[$target], $detailTargets, true)) {
                    $errors[$target] = 'detailTarget';
                }
            }
            if (
                $row['kind'] === self::SOURCE_DETAIL && ($values[$row['row'] . '_' . self::ROW_DELETE] ?? '0') !== '1'
                && implode('', array_map(static fn (string $name): string => $values[$row['row'] . '_' . $name], ['page', 'quote', 'source_link', 'comment'])) === ''
            ) {
                $errors[$row['row'] . '_page'] ??= 'detailEmpty';
            }
        }
        if (
            $values[self::CALL_NAME] !== '' && array_intersect([self::CALL_NAME, self::GIVEN_NAMES], $changedFields) !== []
            && !in_array($values[self::CALL_NAME], self::splitGivenNames($values[self::GIVEN_NAMES]), true)
        ) {
            $errors[self::CALL_NAME] ??= 'callName';
        }
        $coordinates = array_keys(Address::COORDINATES);
        $missingCoordinates = array_filter($coordinates, static fn (string $field): bool => $values[$field] === '');
        if (count($missingCoordinates) === 1 && array_intersect($coordinates, $changedFields) !== []) {
            $errors[current($missingCoordinates)] = 'coordinatePair';
        }
        foreach ($changedEvents as $event) {
            $error = self::validateDate($values, $event, '') ?: self::validateDate($values, $event, '_two');
            if ($error !== '') {
                $errors[$event] = $error;
            }
        }
        if (
            array_intersect(['birth', 'death'], $changedEvents) !== [] && !isset($errors['birth']) && !isset($errors['death'])
            && (int)$values['birth_year'] > 0 && (int)$values['death_year'] > 0
            && (int)$values['death_year'] < (int)$values['birth_year']
        ) {
            $errors['death'] = 'deathBeforeBirth';
        }

        foreach ($changedEvents as $event) {
            $changedFields = [...$changedFields, ...self::getEventFields($event)];
        }
        $changes = [];
        foreach (array_unique($changedFields) as $field) {
            $changes[$field] = ['old' => $current[$field], 'new' => $values[$field]];
        }

        return ['values' => $values, 'changes' => $changes, 'errors' => $errors];
    }

    /**
     * Only events of the type "other" have a name of their own. The name is removed if the editor chose another type.
     *
     * @param array<string, string> $values
     * @param array<string, string> $current
     * @return array<string, string>
     */
    private static function removeEventNames(array $values, array $current): array
    {
        foreach (array_keys($values) as $field) {
            $row = self::parseRowField($field);
            if ($row === null || $row['name'] !== 'event_name') {
                continue;
            }
            $type = $row['row'] . '_' . self::EVENT_TYPE;
            if ($values[$type] !== EventTypeService::OTHER && ($values[$type] !== $current[$type] || $current[$field] === '')) {
                $values[$field] = '';
            }
        }

        return $values;
    }

    /**
     * Fills the empty alternative texts of changed photos.
     *
     * @param array<string, string> $values
     * @param array<string, string> $current
     * @return array<string, string>
     */
    private static function completeAlternativeTexts(array $values, array $current): array
    {
        foreach (array_keys($values) as $field) {
            $row = self::parseRowField($field);
            if ($row === null || $row['kind'] !== self::PHOTO || $row['name'] !== 'alternative') {
                continue;
            }
            $names = array_keys([...self::getRowDefaults(self::PHOTO), self::ROW_FILE => '']);
            $texts = $currentTexts = [];
            foreach ($names as $name) {
                $texts[$name] = $values[$row['row'] . '_' . $name] ?? '';
                $currentTexts[$name] = $current[$row['row'] . '_' . $name] ?? '';
            }
            if ($texts !== $currentTexts) {
                $values[$field] = PhotoTexts::completeAlternative($texts, $currentTexts);
            }
        }

        return $values;
    }

    /**
     * Returns the order of the photos. It is only changed if it differs from the usual one, where new photos are the last.
     *
     * @param array<string, string> $values
     */
    private static function normalizePhotoOrder(array $values, string $currentOrder): string
    {
        $photos = self::splitPhotoOrder($currentOrder);
        for ($number = 1; $number <= self::MAX_NEW_ROWS; $number++) {
            if (($values[self::PHOTO . '_new' . $number . '_' . self::ROW_FILE] ?? '') !== '') {
                $photos[] = 'new' . $number;
            }
        }
        $order = self::sortPhotos($photos, $values[self::PHOTO_ORDER]);

        return $order === $photos ? $currentOrder : implode(',', $order);
    }

    /**
     * Sorts photos by the order chosen by the editor. Photos that are not part of it are the last.
     *
     * @param list<string> $photos
     * @return list<string>
     */
    public static function sortPhotos(array $photos, string $order): array
    {
        $sorted = array_values(array_intersect(array_unique(self::splitPhotoOrder($order)), $photos));

        return [...$sorted, ...array_values(array_diff($photos, $sorted))];
    }

    /**
     * @return list<string>
     */
    public static function splitPhotoOrder(string $order): array
    {
        return $order === '' ? [] : explode(',', $order);
    }

    /**
     * @return list<string>
     */
    public static function splitGivenNames(string $names): array
    {
        return array_values(array_unique(array_filter(
            array_map(trim(...), explode(',', $names)),
            static fn (string $name): bool => $name !== ''
        )));
    }

    /**
     * Removes invalid UTF-8 and control characters except for line breaks, they are never part of a real value.
     */
    public static function cleanText(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", mb_scrub($value, 'UTF-8'));

        return trim((string)preg_replace('/[^\P{C}\n\x{200C}\x{200D}]/u', ' ', $value));
    }

    private static function normalize(string $field, string $value): string
    {
        $value = self::cleanText($value);
        if (self::isNumeric($field)) {
            return $value === '' ? '0' : (ctype_digit($value) ? (string)(int)$value : $value);
        }
        if (self::isPhotoDate($field)) {
            return PhotoDate::normalize($value) ?? $value;
        }
        if ($field === self::GIVEN_NAMES || $field === self::SURNAME) {
            $value = trim((string)preg_replace('/\s+/u', ' ', $value));
            return $field === self::GIVEN_NAMES ? implode(', ', self::splitGivenNames($value)) : $value;
        }
        if ($field === self::CALL_NAME) {
            return trim((string)preg_replace('/\s+/u', ' ', $value));
        }
        if (isset(Address::COORDINATES[$field])) {
            return Address::normalizeCoordinate($value);
        }
        if (self::isFurtherName($field)) {
            return trim((string)preg_replace('/\s+/u', ' ', $value));
        }

        return match (self::getRecordFieldType($field)) {
            // A "#" at the beginning would look like a reference.
            'name', 'personName' => trim((string)preg_replace(['/\s+/u', '/^[#\s]+/u'], [' ', ''], $value)),
            'line' => trim((string)preg_replace('/\s+/u', ' ', $value)),
            'zip', 'country', 'region' => ctype_digit($value) ? ltrim($value, '0') : $value,
            'coordinate' => Address::normalizeCoordinate($value),
            default => $value,
        };
    }

    private static function isNumeric(string $field): bool
    {
        return self::isFlag($field) || self::getEvent($field) !== '';
    }

    /**
     * Returns whether a field contains the given names or the surname of a further name.
     */
    private static function isFurtherName(string $field): bool
    {
        $row = self::parseRowField($field);

        return $row !== null && $row['kind'] === self::NAME && in_array($row['name'], ['given_names', 'surname'], true);
    }

    /**
     * Returns the type of a field for the description of a new record, see {@see self::RECORDS}, otherwise an empty string.
     */
    public static function getRecordFieldType(string $field): string
    {
        $row = self::parseRowField($field);

        return $row === null ? '' : self::RECORDS[$row['kind']][$row['name']][0] ?? '';
    }

    private static function validateRecordField(string $field, string $value): string
    {
        $row = self::parseRowField($field);
        [$type, $maxLength] = self::RECORDS[$row['kind']][$row['name']];
        if ($value === '') {
            return '';
        }
        if (mb_strlen($value) > $maxLength) {
            return $type === 'zip' ? 'zip' : 'tooLong';
        }

        return match ($type) {
            'name' => preg_match('/[<>|{}\\\\]/', $value) === 1 || preg_match('/[\p{L}\p{N}]/u', $value) !== 1 ? 'name' : '',
            // Several given names are separated by commas.
            'personName' => preg_match($row['kind'] === 'givennames' ? '/[<>|{}\\\\",]/' : '/[<>|{}\\\\"]/', $value) === 1 || preg_match('/\p{L}/u', $value) !== 1 ? 'name' : '',
            'zip' => ctype_digit($value) ? '' : 'zipDigits',
            'country', 'region' => ctype_digit($value) ? '' : 'invalid',
            'link' => self::isLink($value) ? '' : 'link',
            'coordinate' => Address::isCoordinate($value, $row['name'] === 'latitude' ? 90 : 180) ? '' : 'coordinate',
            default => '',
        };
    }

    private static function isLink(string $value): bool
    {
        return preg_match('#^https?://[^\s"<>]+$#i', $value) === 1;
    }

    private static function isPhotoDate(string $field): bool
    {
        $row = self::parseRowField($field);

        return $row !== null && $row['kind'] === self::PHOTO && $row['name'] === self::PHOTO_DATE;
    }

    private static function isFlag(string $field): bool
    {
        return in_array(self::parseRowField($field)['name'] ?? $field, self::FLAGS, true);
    }

    private static function validateField(string $field, string $value): string
    {
        if ($field === 'gender') {
            return in_array($value, self::GENDERS, true) ? '' : 'invalid';
        }
        if ((self::parseRowField($field)['name'] ?? '') === self::MARRIAGE_TYPE) {
            return in_array($value, self::MARRIAGE_TYPES, true) ? '' : 'invalid';
        }
        if (self::isFlag($field)) {
            return in_array($value, ['0', '1'], true) ? '' : 'invalid';
        }
        if (str_ends_with($field, '_precision')) {
            return in_array($value, self::PRECISIONS, true) ? '' : 'invalid';
        }
        if ($field === self::SURNAME || $field === self::GIVEN_NAMES) {
            return self::validateNames($field, $value);
        }
        $reference = self::getReference($field);
        if ($reference !== null) {
            return self::validateReferences($reference['table'], $value);
        }
        if (self::getRecordFieldType($field) !== '') {
            return self::validateRecordField($field, $value);
        }
        if (self::isPhotoDate($field)) {
            return PhotoDate::normalize($value) === null ? 'photoDate' : '';
        }
        $maxLength = self::TEXTS[$field] ?? self::ROW_TEXTS[self::parseRowField($field)['name'] ?? ''] ?? null;
        if ($maxLength !== null && mb_strlen($value) > $maxLength) {
            return 'tooLong';
        }
        if (self::isFurtherName($field) && $value !== '' && (preg_match('/[<>|{}\\\\"]/', $value) === 1 || preg_match('/\p{L}/u', $value) !== 1)) {
            return 'name';
        }
        if ((self::parseRowField($field)['name'] ?? '') === 'source_link' && $value !== '' && !self::isLink($value)) {
            return 'link';
        }
        if ($field === 'address_zip' && $value !== '' && preg_match('/^[\p{L}\d][\p{L}\d -]*$/u', $value) !== 1) {
            return 'zip';
        }
        if (isset(Address::COORDINATES[$field]) && $value !== '' && !Address::isCoordinate($value, Address::COORDINATES[$field])) {
            return 'coordinate';
        }
        if ($field === 'email' && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return 'email';
        }

        return '';
    }

    private static function validateNames(string $field, string $value): string
    {
        $names = $field === self::SURNAME ? array_filter([$value]) : self::splitGivenNames($value);
        if (count($names) > self::MAX_NAMES) {
            return 'tooLong';
        }
        foreach ($names as $name) {
            if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
                return 'tooLong';
            }
            if (preg_match('/[<>|{}\\\\"]/', $name) === 1 || preg_match('/\p{L}/u', $name) !== 1) {
                return 'name';
            }
        }

        return '';
    }

    private static function validateReferences(string $table, string $value): string
    {
        $references = RelatedRecords::split($value);
        if (count($references) > self::MAX_NAMES) {
            return 'tooLong';
        }
        foreach ($references as $reference) {
            if (RelatedRecords::getUid($reference) > 0) {
                continue;
            }
            if ($table === 'person') {
                return 'person';
            }
            if (mb_strlen($reference) > self::MAX_REFERENCE_LENGTH) {
                return 'tooLong';
            }
            if (preg_match('/[<>|{}\\\\]/', $reference) === 1 || preg_match('/[\p{L}\p{N}]/u', $reference) !== 1) {
                return 'name';
            }
        }

        return '';
    }

    /**
     * @param array<string, string> $values
     * @param string $suffix Empty or "_two" for the second date
     */
    private static function validateDate(array $values, string $event, string $suffix): string
    {
        [$day, $month, $year] = array_map(
            static fn (string $part): string => $values[$event . '_' . $part . $suffix],
            ['day', 'month', 'year']
        );
        foreach ([[$day, 31], [$month, 12], [$year, (int)date('Y')]] as [$number, $maximum]) {
            if (!ctype_digit($number) || (int)$number > $maximum) {
                return 'date';
            }
        }
        if ((int)$day > 0 && (int)$month > 0) {
            // Without a year, the 29th of February is possible.
            return checkdate((int)$month, (int)$day, (int)$year ?: 2000) ? '' : 'date';
        }

        return '';
    }
}
