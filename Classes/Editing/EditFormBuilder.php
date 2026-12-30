<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\AddressService;
use KBM\Genealogy\Service\CountryService;
use KBM\Genealogy\Service\EventTypeService;
use KBM\Genealogy\Service\NameTypeService;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Prepares the values and suggestions for the edit form of the website
 */
final class EditFormBuilder
{
    /** Fields of new records whose description says who can read them or what to enter */
    private const RECORD_FIELDS_WITH_HELP = ['sn_comment', 'sn_source', 'gn_comment', 'gn_source', 'lo_comment', 'lo_source', 's_comment', 'call_number', 'is_nobility'];

    public function __construct(
        private readonly PersonRepository $personRepository,
        private readonly PersonDataService $personDataService,
        private readonly RelatedRecords $relatedRecords,
        private readonly PhotoUploads $photoUploads,
        private readonly EventTypeService $eventTypeService,
        private readonly NameTypeService $nameTypeService,
        private readonly ChangePresenter $changePresenter,
        private readonly AddressService $addressService,
        private readonly AddressInput $addressInput,
        private readonly CountryService $countryService
    ) {
    }

    /**
     * Returns the values an editor may see and change, or null if the person does not exist.
     *
     * Parents, partners and related people hidden by the privacy policy are left out. So they can not be changed either.
     *
     * @return array<string, string>|null
     */
    public function getEditableValues(int $personUid): ?array
    {
        $values = $this->personDataService->getValues($personUid);
        if ($values === null) {
            return null;
        }

        foreach (['mother', 'father'] as $field) {
            $uid = RelatedRecords::getUid($values[$field]);
            if ($uid > 0 && !$this->personRepository->isUidVisibleByCurrentPolicy($uid)) {
                unset($values[$field]);
            }
        }
        foreach ([EditableFields::MARRIAGE, EditableFields::RELATION] as $kind) {
            foreach ($this->personDataService->findOtherPeople($personUid, $kind) as $uid => $otherPerson) {
                if (!$this->personRepository->isUidVisibleByCurrentPolicy($otherPerson)) {
                    $prefix = $kind . '_' . $uid . '_';
                    $values = array_filter($values, static fn (string $field): bool => !str_starts_with($field, $prefix), ARRAY_FILTER_USE_KEY);
                }
            }
        }

        // Source details of partnerships that were left out
        $targets = EditableFields::findDetailTargets($values);
        foreach ($values as $field => $target) {
            $row = EditableFields::parseRowField($field);
            if ($row !== null && $row['name'] === EditableFields::DETAIL_TARGET && $target !== '' && !in_array($target, $targets, true)) {
                $prefix = $row['row'] . '_';
                $values = array_filter($values, static fn (string $field): bool => !str_starts_with($field, $prefix), ARRAY_FILTER_USE_KEY);
            }
        }

        return $values;
    }

    /**
     * Returns how a new person can be related to an existing one: "father", "mother", "brother", "sister", "partner",
     * "son" and "daughter".
     *
     * Father and mother are only possible if they are missing. Brothers and sisters need a parent they have in common.
     *
     * @return list<string>
     */
    public function findPossibleRelations(Person $relative): array
    {
        $missingParents = $this->findMissingParents($relative);
        $canHaveFamily = $this->canHaveFamily($relative);

        return [
            ...in_array('m', $missingParents, true) ? ['father'] : [],
            ...in_array('f', $missingParents, true) ? ['mother'] : [],
            ...$this->findVisibleParents($relative) === [] ? [] : ['brother', 'sister'],
            ...$canHaveFamily ? ['partner'] : [],
            ...$canHaveFamily && in_array($relative->getGender(), ['m', 'f'], true) ? ['son', 'daughter'] : [],
        ];
    }

    /**
     * Returns the values the form for a new relative starts with.
     *
     * @return array<string, string>
     */
    public function getValuesForRelative(Person $relative, string $relation): array
    {
        if (!in_array($relation, $this->findPossibleRelations($relative), true)) {
            return [];
        }

        $reference = '#' . $relative->getUid();
        $parentField = RelatedRecords::getParentField((string)$relative->getGender());

        return match ($relation) {
            'father' => [EditableFields::PARENT_OF => $reference, 'gender' => 'm'],
            'mother' => [EditableFields::PARENT_OF => $reference, 'gender' => 'f'],
            'brother' => [...$this->findVisibleParents($relative), 'gender' => 'm'],
            'sister' => [...$this->findVisibleParents($relative), 'gender' => 'f'],
            'partner' => [EditableFields::MARRIAGE . '_new1_' . EditableFields::ROW_PERSON => $reference],
            'son' => [$parentField => $reference, 'gender' => 'm'],
            'daughter' => [$parentField => $reference, 'gender' => 'f'],
            default => [],
        };
    }

    /**
     * Checks if a person is or became old enough for a partner or a child, with the minimum age of the search for parents.
     *
     * Only exact dates are used, because someone who died "after 1950" may have become much older.
     */
    private function canHaveFamily(Person $person): bool
    {
        $age = $person->getComputedAge();
        if ($age === null || (int)$person->getBirthPrecision() !== 0 || (int)$person->getDeathPrecision() !== 0) {
            return true;
        }

        $settings = BackendUtility::getPagesTSconfig((int)$person->getPid())['tx_genealogy.'] ?? [];
        $minimumAges = [];
        foreach (['f' => 'Mother', 'm' => 'Father'] as $gender => $parent) {
            if (!in_array($person->getGender(), ['f', 'm'], true) || $person->getGender() === $gender) {
                $minimumAges[] = ($settings['restrict' . $parent . 'Search'] ?? false) ? (int)$settings[$parent . 'MinAge'] : 0;
            }
        }

        return $age >= min($minimumAges);
    }

    /**
     * Returns the parents the editor may see.
     *
     * @return array<string, string> Reference by field
     */
    private function findVisibleParents(Person $person): array
    {
        $values = $this->getEditableValues((int)$person->getUid()) ?? [];

        return array_filter(array_intersect_key($values, ['mother' => true, 'father' => true]), static fn (string $value): bool => $value !== '');
    }

    /**
     * @return list<string> Genders of the parents that are not known
     */
    private function findMissingParents(Person $person): array
    {
        $values = $this->personDataService->getValues((int)$person->getUid()) ?? [];

        return array_values(array_filter(
            ['f', 'm'],
            static fn (string $gender): bool => ($values[RelatedRecords::getParentField($gender)] ?? '') === ''
        ));
    }

    /**
     * Returns the people an editor may choose as parent or partner.
     *
     * @return array<int, array{uid:int,label_name:string,gender:string,birth_year:int}> By uid
     */
    public function findPeople(int $folder): array
    {
        return $this->personRepository->findSuggestions($folder);
    }

    /**
     * Returns the variables for the template of the form.
     *
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array<string, mixed>
     */
    public function build(EditContext $context, array $values, array $errors): array
    {
        $personUid = $context->getPersonUid();

        return [
            'values' => $this->formatValues($values),
            'events' => $this->buildEvents($values, $errors),
            'hiddenParents' => $this->findHiddenParents($personUid, $values),
            'marriages' => $this->addEventRows($this->buildRows($personUid, EditableFields::MARRIAGE, $values, $errors), $context->folder, $values, $errors),
            'personEvents' => $this->buildEventRows($context->folder, '', $values, $errors),
            'furtherNames' => $this->buildTypedRows(EditableFields::NAME, '', $this->nameTypeService->getTypes($context->folder), $values, $errors),
            'sourceDetails' => $this->buildDetailRows($personUid, $values, $errors),
            'relations' => $this->buildRows($personUid, EditableFields::RELATION, $values, $errors),
            'photos' => $this->buildPhotos($personUid, $values, $errors),
            'addresses' => $this->buildAddresses($personUid, $values),
            'canKeepAddress' => !$context->isNew() && $this->addressInput->canKeepAddress($context->folder),
            'recordForms' => $this->buildRecordForms($context->folder),
            'recordErrors' => $this->buildRecordErrors($values, $errors),
            'suggestions' => $this->buildSuggestions($personUid, (int)$values['birth_year'], $context->folder),
        ];
    }

    /**
     * Returns the fields for the description of new places, sources and other records, see form-new-records.js.
     *
     * @return array<string, array{fields:list<array<string, mixed>>,rows:list<string>,countries:array<int, array<string, mixed>>,regions:string,defaults:array<string, int>}>
     *         By table (without prefix)
     */
    private function buildRecordForms(int $folder): array
    {
        $forms = [];
        foreach (EditableFields::RECORDS as $table => $configurations) {
            $fields = [];
            foreach ($configurations as $name => [$type, $maxLength, $isRequired]) {
                $fields[] = ['name' => $name, 'type' => $type === 'personName' ? 'name' : $type, 'isPersonName' => $type === 'personName', 'maxLength' => $maxLength, 'isRequired' => $isRequired, 'hasHelp' => in_array($name, self::RECORD_FIELDS_WITH_HELP, true)];
            }
            $forms[$table] = [
                'fields' => $fields,
                'rows' => array_map(static fn (int $number): string => $table . '_new' . $number, range(1, EditableFields::MAX_NEW_RECORDS)),
                'countries' => [],
                'regions' => '',
                'defaults' => [],
            ];
        }
        $regions = [];
        foreach ($this->countryService->getRegions() as $uid => $region) {
            $regions[$region['country']][] = [$uid, $region['label'], $region['code']];
        }
        $forms['location']['countries'] = $this->countryService->getCountries();
        $forms['location']['regions'] = json_encode($regions, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $forms['location']['defaults'] = $this->findLocationDefaults($folder);

        return $forms;
    }

    /**
     * Returns the default country and region of new places. The forms of the backend use the same page TSconfig.
     *
     * @return array{country?:int,region?:int}
     */
    private function findLocationDefaults(int $folder): array
    {
        $settings = BackendUtility::getPagesTSconfig(RelatedRecords::getDataFolder($folder))['TCAdefaults.'][RelatedRecords::TABLE_PREFIX . 'location.'] ?? [];
        $country = (int)($settings['country'] ?? 0);
        if (!isset($this->countryService->getCountries()[$country])) {
            return [];
        }
        $region = (int)($settings['region'] ?? 0);

        return $this->countryService->isRegionOf($region, $country) ? ['country' => $country, 'region' => $region] : ['country' => $country];
    }

    /**
     * The fields of new records are only visible in a window, so their errors are listed above the form.
     *
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return list<array{label:string,error:string}>
     */
    private function buildRecordErrors(array $values, array $errors): array
    {
        $changes = array_map(static fn (string $value): array => ['old' => '', 'new' => $value], $values);
        $recordErrors = [];
        foreach ($errors as $field => $error) {
            if (EditableFields::getRecordFieldType($field) !== '') {
                $recordErrors[] = ['label' => $this->changePresenter->buildLabel($field, '', $changes, 0, true), 'error' => $error];
            }
        }

        return $recordErrors;
    }

    /**
     * Converts references to texts. Fields for several records become a list with an empty entry at the end.
     *
     * @param array<string, string> $values
     * @return array<string, string|list<string>>
     */
    private function formatValues(array $values): array
    {
        foreach ($values as $field => $value) {
            $reference = EditableFields::getReference($field);
            if ($reference === null) {
                continue;
            }
            $texts = array_map(
                // "? " marks a person that was not found.
                fn (string $item): string => $reference['table'] === 'person' && str_starts_with($item, '? ')
                    ? substr($item, 2)
                    : $this->relatedRecords->getText($reference['table'], $item),
                RelatedRecords::split($value)
            );
            $values[$field] = $reference['multiple'] ? [...$texts, ''] : $texts[0] ?? '';
        }

        return $values;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array<string, array{name:string,label:string,values:array<string, string>,error:string}>
     */
    private function buildEvents(array $values, array $errors): array
    {
        $events = [];
        foreach (array_unique(array_filter(array_map(EditableFields::getEvent(...), array_keys($values)))) as $event) {
            $events[$event] = [
                'name' => $event,
                'label' => EditableFields::parseRowField($event)['name'] ?? $event,
                'values' => array_combine(
                    EditableFields::EVENT_PARTS,
                    // Unknown parts of a date are stored as 0 and displayed as empty fields.
                    array_map(static fn (string $field): string => $values[$field] === '0' ? '' : $values[$field], EditableFields::getEventFields($event))
                ),
                'error' => $errors[$event] ?? $errors[$event . '_precision'] ?? '',
            ];
        }

        return $events;
    }

    /**
     * @param array<string, string> $values
     * @return array<string, Person> Hidden parents by field
     */
    private function findHiddenParents(int $personUid, array $values): array
    {
        $allValues = $this->personDataService->getValues($personUid) ?? [];
        $parents = [];
        foreach (['mother', 'father'] as $field) {
            if (!isset($values[$field])) {
                $uid = RelatedRecords::getUid($allValues[$field] ?? '');
                $parents[$field] = $this->personRepository->findByUids([$uid])[$uid] ?? null;
            }
        }

        return $parents;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>}
     */
    private function buildRows(int $personUid, string $kind, array $values, array $errors): array
    {
        $rows = ['existing' => [], 'new' => []];
        foreach ($this->personDataService->findOtherPeople($personUid, $kind) as $uid => $otherPerson) {
            $id = $kind . '_' . $uid;
            $isVisible = isset($values[$id . '_' . EditableFields::ROW_DELETE]);
            $rows['existing'][] = [
                'id' => $id,
                'isVisible' => $isVisible,
                'title' => $isVisible ? $this->relatedRecords->getText('person', '#' . $otherPerson) : '',
                'hiddenPerson' => $isVisible ? null : ($this->personRepository->findByUids([$otherPerson])[$otherPerson] ?? null),
                'isOpen' => $this->hasError($id, $errors),
            ];
        }
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $id = $kind . '_new' . $number;
            $rows['new'][] = [
                'id' => $id,
                'isNew' => true,
                'isOpen' => $this->hasError($id, $errors) || $values[$id . '_' . EditableFields::ROW_PERSON] !== '',
            ];
        }

        return $rows;
    }

    /**
     * Adds their events to the partnerships.
     *
     * @param array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>} $marriages
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>}
     */
    private function addEventRows(array $marriages, int $folder, array $values, array $errors): array
    {
        foreach ($marriages as $group => $rows) {
            foreach ($rows as $index => $row) {
                if ($row['isVisible'] ?? true) {
                    $marriages[$group][$index]['events'] = $this->buildEventRows($folder, $row['id'], $values, $errors);
                }
            }
        }

        return $marriages;
    }

    /**
     * @param string $marriage For example "marriage_12", empty for the events of the person
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>}
     */
    private function buildEventRows(int $folder, string $marriage, array $values, array $errors): array
    {
        $types = $this->eventTypeService->getTypes($folder, $marriage === '' ? EventTypeService::PERSON : EventTypeService::COUPLE);

        return $this->buildTypedRows(EditableFields::EVENT, $marriage, $types, $values, $errors);
    }

    /**
     * Returns the events or further names of the form.
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     * @param string $marriage For example "marriage_12", empty for the records of the person
     * @param array<string, array{label:string,gedcom:string,isDisabled:bool}> $types
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>}
     */
    private function buildTypedRows(string $kind, string $marriage, array $types, array $values, array $errors): array
    {
        $typeField = $kind === EditableFields::NAME ? EditableFields::NAME_TYPE : EditableFields::EVENT_TYPE;
        $rows = ['existing' => [], 'new' => []];
        foreach ($values as $field => $type) {
            $row = EditableFields::parseRowField($field);
            if ($row === null || $row['parent'] !== $marriage || $row['name'] !== $typeField) {
                continue;
            }
            $isNew = !ctype_digit($row['uid']);
            $options = array_map(
                static fn (array $configuration): string => $configuration['label'],
                array_filter($types, static fn (array $configuration, string|int $key): bool => !$configuration['isDisabled'] || (string)$key === $type, ARRAY_FILTER_USE_BOTH)
            );
            $rows[$isNew ? 'new' : 'existing'][] = [
                'id' => $row['row'],
                'title' => $isNew ? '' : $this->personDataService->findTitle($kind, (int)$row['uid']),
                // The current type is always part of the list, even if it is not configured any more.
                'types' => ['' => ''] + $options + [$type => $type],
                'isOpen' => $this->hasError($row['row'], $errors) || ($isNew && $this->hasValue($kind, $row['row'], $values)),
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return array{existing:list<array<string, mixed>>,new:list<array<string, mixed>>,options:array<string, string>,targets:string}
     */
    private function buildDetailRows(int $personUid, array $values, array $errors): array
    {
        // form-records.js updates the options as soon as a source is entered or removed, so it needs all targets.
        $labels = [];
        foreach (EditableFields::findDetailTargets([...$values, ...array_fill_keys($this->findDeleteFields($values), '0')]) as $target) {
            $labels[$target] = $this->changePresenter->buildTargetLabel($target, $personUid);
        }
        $counts = array_count_values($labels);
        $targets = [];
        foreach ($labels as $target => $label) {
            // Two events can have the same title.
            $targets[] = [
                'value' => $target,
                'label' => $counts[$label] > 1 ? $label . ' #' . (EditableFields::parseRowField($target . '_' . EditableFields::ROW_DELETE)['uid'] ?? $target) : $label,
                'source' => EditableFields::getSourceField($target),
            ];
        }
        $options = ['' => ''];
        $offeredTargets = EditableFields::findDetailTargets($values);
        foreach ($targets as ['value' => $target, 'label' => $label, 'source' => $sourceField]) {
            foreach (in_array($target, $offeredTargets, true) ? RelatedRecords::split($values[$sourceField] ?? '') : [] as $reference) {
                $source = $this->relatedRecords->getText('source', $reference);
                $options[$target . '|' . $source] = $label . ' – ' . $source;
            }
        }
        $rows = ['existing' => [], 'new' => [], 'options' => $options, 'targets' => json_encode($targets, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];
        foreach ($values as $field => $target) {
            $row = EditableFields::parseRowField($field);
            if ($row === null || $row['name'] !== EditableFields::DETAIL_TARGET) {
                continue;
            }
            $isNew = !ctype_digit($row['uid']);
            $rows[$isNew ? 'new' : 'existing'][] = [
                'id' => $row['row'],
                'title' => $isNew ? '' : $this->changePresenter->buildTargetLabel($target, $personUid) . ' – ' . $this->personDataService->findDetailText((int)$row['uid']),
                'option' => $target === '' ? '' : $target . '|' . $this->relatedRecords->getText('source', $values[$row['row'] . '_source']),
                'isNew' => $isNew,
                'isOpen' => $this->hasError($row['row'], $errors) || ($isNew && $this->hasValue(EditableFields::SOURCE_DETAIL, $row['row'], $values)),
            ];
        }

        return $rows;
    }

    /**
     * Returns the addresses of partners and parents, without people hidden by the privacy policy.
     *
     * @param array<string, string> $values
     * @return string JSON for form-address.js, empty if there are none
     */
    private function buildAddresses(int $personUid, array $values): string
    {
        $relatives = array_values($this->personDataService->findOtherPeople($personUid, EditableFields::MARRIAGE));
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $relatives[] = RelatedRecords::getUid($values[EditableFields::MARRIAGE . '_new' . $number . '_' . EditableFields::ROW_PERSON] ?? '');
        }
        foreach (['mother', 'father'] as $field) {
            $relatives[] = RelatedRecords::getUid($values[$field] ?? '');
        }

        $addresses = [];
        foreach ($this->addressService->findAddresses(array_values(array_unique(array_filter($relatives)))) as $uid => $address) {
            if ($uid === $personUid || !$this->personRepository->isUidVisibleByCurrentPolicy($uid)) {
                continue;
            }
            $addresses[] = [
                'label' => sprintf((string)LocalizationUtility::translate('LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:address.takeOver'), $address['name']),
                'values' => [
                    ...array_intersect_key($address, array_flip(Address::FIELDS)),
                    'city' => $address['city'] > 0 ? $this->relatedRecords->getText('location', '#' . $address['city']) : '',
                ],
            ];
        }

        return $addresses === [] ? '' : json_encode($addresses, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<string, string> $values
     * @return list<string> For example "event_5_delete"
     */
    private function findDeleteFields(array $values): array
    {
        return array_values(array_filter(
            array_keys($values),
            static fn (string $field): bool => (EditableFields::parseRowField($field)['name'] ?? '') === EditableFields::ROW_DELETE
        ));
    }

    /**
     * Returns whether any field of a new event, further name or of new source details is filled in.
     *
     * @param EditableFields::EVENT|EditableFields::NAME|EditableFields::SOURCE_DETAIL $kind
     * @param array<string, string> $values
     */
    private function hasValue(string $kind, string $rowId, array $values): bool
    {
        foreach (EditableFields::getRowDefaults($kind) as $name => $default) {
            if ($values[$rowId . '_' . $name] !== $default) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @return list<array<string, mixed>> In the order chosen by the editor
     */
    private function buildPhotos(int $personUid, array $values, array $errors): array
    {
        $photos = [];
        foreach (array_keys($this->personDataService->findPhotos($personUid)) as $uid) {
            $photos[(string)$uid] = ['id' => EditableFields::PHOTO . '_' . $uid, 'token' => (string)$uid, 'reference' => $uid];
        }
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $token = 'new' . $number;
            $id = EditableFields::PHOTO . '_' . $token;
            $file = $values[$id . '_' . EditableFields::ROW_FILE];
            $photos[$token] = [
                'id' => $id,
                'token' => $token,
                'file' => $file,
                'preview' => $this->photoUploads->getPreview($file),
                'isOpen' => $file !== '' || $this->hasError($id, $errors),
            ];
        }

        return array_map(
            static fn (string $token): array => $photos[$token],
            EditableFields::sortPhotos(array_map(strval(...), array_keys($photos)), $values[EditableFields::PHOTO_ORDER])
        );
    }

    /**
     * @param array<string, string> $errors
     */
    private function hasError(string $rowId, array $errors): bool
    {
        return array_filter(array_keys($errors), static fn (string $field): bool => str_starts_with($field, $rowId . '_')) !== [];
    }

    /**
     * Parents and partners are restricted like in the backend, see {@see \KBM\Genealogy\UserFuncs\PersonSuggestReceiver}.
     *
     * @return array<string, list<string>> Texts by name of the list
     */
    private function buildSuggestions(int $personUid, int $birthYear, int $folder): array
    {
        $suggestions = [];
        foreach (['givennames', 'surnames', 'titles', 'namesuffixes', 'profession', 'location', 'source', 'denomination'] as $table) {
            $suggestions[$table] = $this->relatedRecords->getSuggestions($table, $folder);
        }

        $settings = BackendUtility::getPagesTSconfig($folder)['tx_genealogy.'] ?? [];
        $people = $this->findPeople($folder);
        unset($people[$personUid]);
        $isParent = static function (array $candidate, string $gender, string $parent) use ($settings, $birthYear): bool {
            if ($candidate['gender'] !== $gender) {
                return false;
            }
            $age = $birthYear - $candidate['birth_year'];

            return $birthYear === 0 || !($settings['restrict' . $parent . 'Search'] ?? false)
                || ($age >= (int)$settings[$parent . 'MinAge'] && $age <= (int)$settings[$parent . 'MaxAge']);
        };
        $isPartner = static fn (array $candidate): bool => $birthYear === 0 || $candidate['birth_year'] === 0
            || !($settings['restrictPartnerSearch'] ?? false)
            || abs($birthYear - $candidate['birth_year']) <= (int)$settings['maxPartnerAgeDifference'];

        $filters = [
            'mother' => static fn (array $candidate): bool => $isParent($candidate, 'f', 'Mother'),
            'father' => static fn (array $candidate): bool => $isParent($candidate, 'm', 'Father'),
            'marriage' => $isPartner,
            'relation' => static fn (): bool => true,
        ];
        foreach ($filters as $list => $filter) {
            $suggestions[$list] = array_values(array_map(
                static fn (array $candidate): string => RelatedRecords::buildPersonText($candidate['uid'], $candidate['label_name']),
                array_filter($people, $filter)
            ));
        }

        return $suggestions;
    }
}
