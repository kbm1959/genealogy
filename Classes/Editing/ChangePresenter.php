<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\CountryService;
use KBM\Genealogy\Service\EventTypeService;
use KBM\Genealogy\Service\NameTypeService;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Prepares changes for the templates of the website and the backend. Each date is one row.
 */
final class ChangePresenter
{
    private const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_edit.xlf:';
    private const LABELS_DB = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:';
    private const PRIVACY_NOTE = 'LLL:EXT:genealogy/Resources/Private/Language/locallang.xlf:tx_genealogy.privacy.notAuthorized';

    /** @var array<int, array<string, array<string, string>>> Labels by folder, kind and type */
    private array $typeLabels = [];

    public function __construct(
        private readonly RelatedRecords $relatedRecords,
        private readonly PersonDataService $personDataService,
        private readonly PersonRepository $personRepository,
        private readonly PhotoUploads $photoUploads,
        private readonly EventTypeService $eventTypeService,
        private readonly NameTypeService $nameTypeService,
        private readonly CountryService $countryService
    ) {
    }

    /**
     * Adds the texts of references and types to a change, so the log stays readable if they get changed or deleted.
     *
     * @param array<string, array{old:string,new:string}> $changes
     * @param int $personUid The changed person, 0 for a new one
     * @return array<string, array{old:string,new:string,oldText?:string,newText?:string}>
     */
    public function addTexts(array $changes, int $folder, int $personUid): array
    {
        foreach ($changes as $field => $change) {
            $row = EditableFields::parseRowField($field);
            if (($row['name'] ?? '') === EditableFields::EVENT_TYPE) {
                $kind = $row['kind'] === EditableFields::COUPLE_EVENT ? EventTypeService::COUPLE : EventTypeService::PERSON;
                foreach (['old', 'new'] as $version) {
                    $changes[$field][$version . 'Text'] = $change[$version] === '' ? '' : $this->eventTypeService->getLabel($folder, $kind, $change[$version]);
                }
            }
            if (($row['name'] ?? '') === EditableFields::NAME_TYPE) {
                foreach (['old', 'new'] as $version) {
                    $changes[$field][$version . 'Text'] = $change[$version] === '' ? '' : $this->nameTypeService->getLabel($folder, $change[$version]);
                }
            }
            if (($row['name'] ?? '') === EditableFields::DETAIL_TARGET) {
                foreach (['old', 'new'] as $version) {
                    $changes[$field][$version . 'Text'] = $this->buildTargetLabel($change[$version], $personUid);
                }
            }
            if (EditableFields::getReference($field) !== null || in_array(EditableFields::getRecordFieldType($field), ['country', 'region'], true)) {
                $changes[$field]['oldText'] = $this->format($field, [$change['old']]);
                $changes[$field]['newText'] = $this->format($field, [$change['new']]);
            }
        }

        return $changes;
    }

    /**
     * @param array<string, array{old:string,new:string,oldText?:string,newText?:string}> $changes
     * @param int $personUid The changed person, 0 for a new one
     * @param int $folder Folder of the person
     * @param array<string, string>|null $current Current values of the person, to find changes made in the meantime
     * @param bool $applyPrivacy Whether to hide related people according to the privacy policy of the website
     * @return list<array{field:string,label:string,old:string,new:string,current:string,isConflict:bool,upload:string,photo:int}>
     *         upload: name of an uploaded photo, photo: uid of the file reference of an existing one
     */
    public function buildRows(array $changes, int $personUid, int $folder, ?array $current = null, bool $applyPrivacy = false): array
    {
        $personFields = array_flip([
            EditableFields::GIVEN_NAMES,
            EditableFields::SURNAME,
            EditableFields::PARENT_OF,
            ...EditableFields::getReferenceFields(),
            ...EditableFields::getPlainFields(),
        ]);
        // The fields of the person in their usual order, followed by partnerships and relations
        $sortedFields = array_keys(array_intersect_key($personFields, $changes) + $changes);

        $photos = $this->personDataService->findPhotos($personUid);
        $rows = [];
        foreach ($sortedFields as $field) {
            $event = EditableFields::getEvent($field);
            $key = $event ?: $field;
            if (isset($rows[$key])) {
                continue;
            }

            $fields = $event === '' ? [$field] : EditableFields::getEventFields($event);
            $old = array_map(static fn (string $name): string => $changes[$name]['old'] ?? '0', $fields);
            $new = array_map(static fn (string $name): string => $changes[$name]['new'] ?? '0', $fields);
            $now = $current === null ? $old : array_map(static fn (string $name): string => $current[$name] ?? '', $fields);
            $row = EditableFields::parseRowField($field);
            $isTarget = ($row['name'] ?? '') === EditableFields::DETAIL_TARGET;
            // These texts contain names of people.
            $useSavedText = !$applyPrivacy || (!$isTarget && (EditableFields::getReference($field)['table'] ?? '') !== 'person');
            $format = fn (array $values): string => $this->findTranslatedText($field, $row, $values[0], $folder) ?? ($isTarget
                ? $this->buildTargetLabel($values[0], $personUid, $applyPrivacy)
                : $this->format($field, $values, $applyPrivacy));
            $savedText = fn (string $version, string $value): ?string => $useSavedText && isset($changes[$field][$version . 'Text'])
                ? $this->findTranslatedText($field, $row, $value, $folder) ?? $changes[$field][$version . 'Text']
                : null;
            // Only the first row of a photo shows it.
            $photo = ($row['kind'] ?? '') === EditableFields::PHOTO && isset($photos[(int)$row['uid']]) ? (int)$row['uid'] : 0;
            unset($photos[$photo]);
            $oldText = $savedText('old', $old[0]) ?? $format($old);
            $rows[$key] = [
                'field' => $key,
                'label' => $this->buildLabel($field, $event, $changes, $personUid, $applyPrivacy),
                'old' => $oldText,
                'new' => $savedText('new', $new[0]) ?? $format($new),
                'current' => in_array($row['name'] ?? '', [EditableFields::EVENT_TYPE, EditableFields::NAME_TYPE], true) && $now === $old ? $oldText : $format($now),
                'isConflict' => $now !== $old && $now !== $new,
                'upload' => ($row['name'] ?? '') === EditableFields::ROW_FILE ? $new[0] : '',
                'photo' => $photo,
            ];
        }

        return array_values($rows);
    }

    /**
     * The saved texts are in the language of the editor. Returns the text in the current language, or null if there is only
     * the saved one, for example because the type was removed from the configuration.
     *
     * @param array{kind:string,uid:string,name:string}|null $row See {@see EditableFields::parseRowField()}
     */
    private function findTranslatedText(string $field, ?array $row, string $value, int $folder): ?string
    {
        if ($value === '') {
            return null;
        }

        return match ($row['name'] ?? '') {
            EditableFields::EVENT_TYPE => $this->getTypeLabels($folder, $row['kind'] === EditableFields::COUPLE_EVENT ? EventTypeService::COUPLE : EventTypeService::PERSON)[$value] ?? null,
            EditableFields::NAME_TYPE => $this->getTypeLabels($folder, EditableFields::NAME)[$value] ?? null,
            // Other targets contain names that may have changed.
            EditableFields::DETAIL_TARGET => preg_match('/^[a-z]+$/', $value) === 1 ? $this->buildTargetLabel($value, 0) : null,
            default => match (EditableFields::getRecordFieldType($field)) {
                'country' => $this->countryService->getCountries()[(int)$value]['label'] ?? null,
                'region' => $this->countryService->getRegions()[(int)$value]['label'] ?? null,
                default => null,
            },
        };
    }

    /**
     * @param string $kind Person or couple for events, otherwise further names
     * @return array<string, string>
     */
    private function getTypeLabels(int $folder, string $kind): array
    {
        return $this->typeLabels[$folder][$kind] ??= array_map(
            static fn (array $type): string => $type['label'],
            $kind === EditableFields::NAME ? $this->nameTypeService->getTypes($folder) : $this->eventTypeService->getTypes($folder, $kind)
        );
    }

    /**
     * Adds the previews of uploaded photos that are not on the website yet.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function addPreviews(array $rows): array
    {
        return array_map(
            fn (array $row): array => [...$row, 'preview' => $row['upload'] === '' ? '' : $this->photoUploads->getPreview($row['upload'])],
            $rows
        );
    }

    /**
     * Returns the name of a new person like "Muster, Anna".
     *
     * @param array<string, array{old:string,new:string}> $changes
     */
    public function buildNewPersonName(array $changes): string
    {
        return implode(', ', array_filter([
            $changes[EditableFields::SURNAME]['new'] ?? '',
            str_replace(',', '', $changes[EditableFields::GIVEN_NAMES]['new'] ?? ''),
        ]));
    }

    /**
     * @return array<string, string> Labels by value
     */
    public function getPrecisionOptions(): array
    {
        return $this->buildOptions(EditableFields::PRECISIONS, 'person.precision.I.');
    }

    /**
     * @return array<string, string> Labels by value
     */
    public function getGenderOptions(): array
    {
        return $this->buildOptions(EditableFields::GENDERS, 'tx_genealogy_domain_model_person.gender.I.');
    }

    /**
     * @return array<string, string> Labels by value
     */
    public function getMarriageTypeOptions(): array
    {
        return $this->buildOptions(EditableFields::MARRIAGE_TYPES, 'tx_genealogy_domain_model_marriage.marriage_type.I.');
    }

    /**
     * Example: "Partnership with Muster, Anna #12: Wedding"
     *
     * @param array<string, array{old:string,new:string}> $changes
     */
    public function buildLabel(string $field, string $event, array $changes, int $personUid, bool $applyPrivacy): string
    {
        $row = EditableFields::parseRowField($field);
        if ($row === null) {
            if ($field === EditableFields::PHOTO_ORDER) {
                return $this->translate(self::LABELS . 'row.photo.order');
            }

            return $this->translate($event === '' ? self::LABELS_DB . 'tx_genealogy_domain_model_person.' . $field : self::LABELS . 'event.' . $event);
        }

        $name = $row['name'];
        if (isset(EditableFields::RECORDS[$row['kind']])) {
            return $this->buildRecordLabel($row, $changes) . ': ' . $this->translate(self::LABELS_DB . RelatedRecords::TABLE_PREFIX . $row['kind'] . '.' . $name);
        }
        $label = $this->translate(match (true) {
            $event !== '' => self::LABELS . 'event.' . EditableFields::getEvent($name),
            $name === EditableFields::ROW_DELETE => self::LABELS . 'row.delete',
            $name === EditableFields::ROW_FILE, $row['kind'] === EditableFields::PHOTO => self::LABELS . 'row.photo.' . $name,
            $name === EditableFields::ROW_PERSON => self::LABELS . 'row.person.' . $row['kind'],
            EditableFields::isEventKind($row['kind']) => self::LABELS_DB . 'tx_genealogy_domain_model_event.' . $name,
            $row['kind'] === EditableFields::NAME => self::LABELS_DB . 'tx_genealogy_domain_model_furthername.' . $name,
            $name === EditableFields::DETAIL_TARGET => self::LABELS_DB . 'tx_genealogy_domain_model_sourcedetail.fact',
            $row['kind'] === EditableFields::SOURCE_DETAIL => self::LABELS_DB . 'tx_genealogy_domain_model_sourcedetail.' . $name,
            $row['kind'] === EditableFields::RELATION => self::LABELS_DB . 'tx_genealogy_domain_model_furtherrelation.' . $name,
            default => self::LABELS_DB . 'tx_genealogy_domain_model_marriage.' . $name,
        });
        if ($row['kind'] === EditableFields::PHOTO) {
            return sprintf($this->translate(self::LABELS . 'row.photo'), $this->formatPhoto($row['uid'])) . ': ' . $label;
        }
        if ($row['kind'] === EditableFields::EVENT || $row['kind'] === EditableFields::NAME) {
            return $this->buildChildLabel($row['kind'], $row['uid']) . ': ' . $label;
        }
        if ($row['kind'] === EditableFields::SOURCE_DETAIL) {
            return (ctype_digit($row['uid'])
                ? sprintf(
                    $this->translate(self::LABELS . 'row.detail'),
                    $this->personDataService->findDetailText((int)$row['uid']),
                    $this->buildTargetLabel($this->personDataService->findDetailTarget((int)$row['uid']), $personUid, $applyPrivacy)
                )
                : sprintf($this->translate(self::LABELS . 'row.detail.new'), substr($row['uid'], 3))) . ': ' . $label;
        }
        if ($row['kind'] === EditableFields::COUPLE_EVENT) {
            $marriageUid = substr($row['parent'], strlen(EditableFields::MARRIAGE . '_'));

            return $this->buildPeopleLabel(EditableFields::MARRIAGE, $marriageUid, $changes, $personUid, $applyPrivacy)
                . ', ' . $this->buildChildLabel(EditableFields::EVENT, $row['uid']) . ': ' . $label;
        }

        return $this->buildPeopleLabel($row['kind'], $row['uid'], $changes, $personUid, $applyPrivacy) . ': ' . $label;
    }

    /**
     * Example: "New location "54411 Hermeskeil (DEU, RP)""
     *
     * @param array{kind:string,row:string,...} $row See {@see EditableFields::parseRowField()}
     * @param array<string, array{old:string,new:string}> $changes
     */
    private function buildRecordLabel(array $row, array $changes): string
    {
        $values = array_map(static fn (array $change): string => $change['new'], $changes);
        foreach ($this->relatedRecords->findDescriptions($values)[$row['kind']] ?? [] as $label => $description) {
            if ($description['row'] === $row['row']) {
                return sprintf($this->translate(self::LABELS . 'row.' . $row['kind']), $label);
            }
        }

        return $this->translate(self::LABELS . 'edit.new.' . $row['kind']);
    }

    /**
     * Returns what source details belong to, for example "Person: Birth" or "Partner Muster, Anna #12: Marriage".
     *
     * @param string $target See {@see EditableFields::DETAIL_TARGET}
     */
    public function buildTargetLabel(string $target, int $personUid, bool $applyPrivacy = false): string
    {
        if (preg_match('/^(?:marriage_(\d+)_)?(?:(event|name)_(\d+)|([a-z]+))$/', $target, $matches) !== 1) {
            return $target;
        }
        $label = $matches[2] === '' ? $this->translateFact($matches[4]) : $this->buildChildLabel($matches[2], $matches[3]);
        if ($matches[1] === '') {
            return sprintf($this->translate(self::LABELS . 'target.person'), $label);
        }
        $partner = $this->personDataService->findOtherPerson($personUid, EditableFields::MARRIAGE, (int)$matches[1]);

        return sprintf($this->translate(self::LABELS . 'target.marriage'), $this->formatPeople('#' . $partner, $applyPrivacy), $label);
    }

    private function translateFact(string $fact): string
    {
        return $this->translate(self::LABELS_DB . 'tx_genealogy_domain_model_sourcedetail.fact.' . $fact);
    }

    /**
     * Example: "Partnership with Muster, Anna #12"
     *
     * @param string $uid Uid of the partnership or relation, or the name of a new one like "new1"
     * @param array<string, array{old:string,new:string}> $changes
     */
    private function buildPeopleLabel(string $kind, string $uid, array $changes, int $personUid, bool $applyPrivacy): string
    {
        $otherPerson = ctype_digit($uid)
            ? '#' . $this->personDataService->findOtherPerson($personUid, $kind, (int)$uid)
            : $changes[$kind . '_' . $uid . '_' . EditableFields::ROW_PERSON]['new'] ?? '';

        return sprintf($this->translate(self::LABELS . 'row.' . $kind), $this->formatPeople($otherPerson, $applyPrivacy));
    }

    /**
     * Example: "Event "Emigration: 1880, New York"" or "New event 1"
     *
     * @param EditableFields::EVENT|EditableFields::NAME $kind
     * @param string $uid Uid of the event or further name, or the name of a new one like "new1"
     */
    private function buildChildLabel(string $kind, string $uid): string
    {
        return ctype_digit($uid)
            ? sprintf($this->translate(self::LABELS . 'row.' . $kind), $this->personDataService->findTitle($kind, (int)$uid))
            : sprintf($this->translate(self::LABELS . 'row.' . $kind . '.new'), substr($uid, 3));
    }

    /**
     * @param list<string> $values One value or the values of a date in the order of EditableFields::EVENT_PARTS
     */
    private function format(string $field, array $values, bool $applyPrivacy = false): string
    {
        if (EditableFields::getEvent($field) !== '') {
            return $this->formatDate($values);
        }

        if ($field === EditableFields::PHOTO_ORDER) {
            return $this->formatPhotoOrder($values[0]);
        }
        $reference = EditableFields::getReference($field);
        if ($reference !== null) {
            return $reference['table'] === 'person' ? $this->formatPeople($values[0], $applyPrivacy) : implode("\n", array_map(
                fn (string $item): string => $this->relatedRecords->getText($reference['table'], $item),
                RelatedRecords::split($values[0])
            ));
        }

        $recordFieldType = EditableFields::getRecordFieldType($field);
        if ($recordFieldType === 'country' || $recordFieldType === 'region') {
            $records = $recordFieldType === 'country' ? $this->countryService->getCountries() : $this->countryService->getRegions();

            return $records[(int)$values[0]]['label'] ?? $values[0];
        }

        return match (EditableFields::parseRowField($field)['name'] ?? $field) {
            'gender' => $this->getGenderOptions()[$values[0]] ?? $values[0],
            EditableFields::MARRIAGE_TYPE => $values[0] === '' ? '' : ($this->getMarriageTypeOptions()[$values[0]] ?? $values[0]),
            EditableFields::ROW_FILE => $values[0] === '' ? '' : $this->translate(self::LABELS . 'row.photo.uploaded'),
            'address_in_use', 'deceased', 'married', 'divorced', 'is_nobility', EditableFields::ROW_DELETE => $this->translate(self::LABELS . ($values[0] === '1' ? 'yes' : 'no')),
            default => $values[0],
        };
    }

    /**
     * @param string $photo Uid of the file reference or the name of a new photo like "new1"
     */
    private function formatPhoto(string $photo): string
    {
        return ctype_digit($photo)
            ? $this->personDataService->findPhotoName((int)$photo)
            : $this->translate(self::LABELS . 'row.photo.new') . ' ' . substr($photo, 3);
    }

    private function formatPhotoOrder(string $order): string
    {
        $lines = [];
        foreach (EditableFields::splitPhotoOrder($order) as $index => $photo) {
            $lines[] = ($index + 1) . '. ' . $this->formatPhoto($photo);
        }

        return implode("\n", $lines);
    }

    private function formatPeople(string $reference, bool $applyPrivacy): string
    {
        $uid = RelatedRecords::getUid($reference);
        if ($uid > 0 && $applyPrivacy && !$this->personRepository->isUidVisibleByCurrentPolicy($uid)) {
            return $this->translate(self::PRIVACY_NOTE);
        }

        return $reference === '' ? '' : $this->relatedRecords->getText('person', $reference);
    }

    /**
     * @param list<string> $values In the order of EditableFields::EVENT_PARTS
     */
    private function formatDate(array $values): string
    {
        [$day, $month, $year, $precision, $dayTwo, $monthTwo, $yearTwo] = $values;
        $dates = implode(' – ', array_filter([
            $this->formatDay($day, $month, $year),
            $this->formatDay($dayTwo, $monthTwo, $yearTwo),
        ]));

        return trim(($precision === '0' ? '' : ($this->getPrecisionOptions()[$precision] ?? $precision) . ' ') . $dates);
    }

    private function formatDay(string $day, string $month, string $year): string
    {
        return (int)$day + (int)$month + (int)$year === 0
            ? ''
            : sprintf('%s.%s.%s', (int)$day ?: 'xx', (int)$month ?: 'xx', (int)$year ?: 'xxxx');
    }

    /**
     * @param list<string> $values
     * @return array<string, string>
     */
    private function buildOptions(array $values, string $labelPrefix): array
    {
        $options = [];
        foreach ($values as $index => $value) {
            $options[$value] = $this->translate(self::LABELS_DB . $labelPrefix . $index);
        }

        return $options;
    }

    private function translate(string $label): string
    {
        return (string)LocalizationUtility::translate($label);
    }
}
