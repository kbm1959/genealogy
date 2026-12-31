<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use KBM\Genealogy\Editing\RelatedRecords;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Registry;

/**
 * Finds records of a family tree that may describe the same person, name, place and so on. Nothing is changed.
 *
 * @phpstan-type Item array{uid:int, title:string, info:string, uses:int}
 * @phpstan-type Group array{key:string, facts:string, isDifferent:bool, items:list<Item>}
 */
final class DuplicateFinder
{
    /** The field with the name */
    private const NAME_FIELDS = [
        RelatedRecords::TABLE_PREFIX . 'surnames' => 'sn_name',
        RelatedRecords::TABLE_PREFIX . 'givennames' => 'gn_name',
        RelatedRecords::TABLE_PREFIX . 'location' => 'city',
        RelatedRecords::TABLE_PREFIX . 'profession' => 'profession',
        RelatedRecords::TABLE_PREFIX . 'source' => 'source',
        RelatedRecords::TABLE_PREFIX . 'titles' => 'title_long',
        RelatedRecords::TABLE_PREFIX . 'namesuffixes' => 'name_suffix_long',
        RelatedRecords::TABLE_PREFIX . 'denomination' => 'long_title',
    ];
    private const LOCATION = RelatedRecords::TABLE_PREFIX . 'location';
    /** Places with the same name are different if both have a value and the values differ */
    private const LOCATION_FIELDS = ['zip', 'country', 'region'];
    private const PLACE_FIELDS = ['birth_location', 'death_location'];
    private const EVENTS = ['birth', 'death'];
    /** Doubled letters only count as a spelling variant in names of this length */
    private const MIN_LENGTH = 4;
    private const MAX_YEARS = 2;
    private const REGISTRY_NAMESPACE = 'tx_genealogy';
    private const REGISTRY_KEY = 'noDuplicates';
    private const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_maintenance.xlf:';

    private ?\Transliterator $transliterator = null;

    public function __construct(
        private readonly RecordRelations $relations,
        private readonly Registry $registry
    ) {
    }

    /**
     * @return array{people: list<Group>, records: array<string, array{label:string, groups:list<Group>}>, hidden: int}
     *         "hidden" is the number of groups marked as different records
     */
    public function find(FamilyTree $tree, bool $withHidden = false): array
    {
        $uses = $partners = [];
        foreach ($this->relations->findReferences() as $reference) {
            $uses[$reference['target']][$reference['targetUid']] = ($uses[$reference['target']][$reference['targetUid']] ?? 0) + 1;
            if ($reference['target'] === RecordRelations::PERSON && $reference['table'] === RecordRelations::MARRIAGE) {
                $partners[$reference['uid']][] = $reference['targetUid'];
            }
        }
        $different = $this->findDifferent();
        $hidden = 0;

        $records = $names = [];
        foreach (self::NAME_FIELDS as $table => $nameField) {
            $rows = $this->fetchRows($table, $tree);
            $rowsByName = [];
            foreach ($rows as $uid => $row) {
                $name = $this->normalize((string)$row[$nameField]);
                $names[$table][$uid] = $name;
                if ($name !== '') {
                    $rowsByName[$name][$uid] = $row;
                }
            }
            $groups = [];
            foreach ($rowsByName as $rowsOfName) {
                foreach ($table === self::LOCATION ? $this->splitPlaces($rowsOfName) : [$rowsOfName] as $group) {
                    if (count($group) < 2) {
                        continue;
                    }
                    $isDifferent = $this->isDifferent($table, array_keys($group), $different);
                    $hidden += (int)$isDifferent;
                    if (!$isDifferent || $withHidden) {
                        $groups[] = $this->buildGroup($table, $group, $uses[$table] ?? [], $isDifferent);
                    }
                }
            }
            if ($groups !== []) {
                usort($groups, static fn (array $left, array $right): int => strnatcasecmp($left['items'][0]['title'], $right['items'][0]['title']));
                $records[$table] = ['label' => $this->relations->getTableLabel($table), 'groups' => $groups];
            }
        }

        $people = [];
        foreach ($this->findPeople($tree, $names, $partners) as $pair) {
            $isDifferent = $this->isDifferent(RecordRelations::PERSON, array_keys($pair['rows']), $different);
            $hidden += (int)$isDifferent;
            if (!$isDifferent || $withHidden) {
                $people[] = $this->buildGroup(RecordRelations::PERSON, $pair['rows'], $uses[RecordRelations::PERSON] ?? [], $isDifferent, $pair['facts']);
            }
        }

        return ['people' => $people, 'records' => $records, 'hidden' => $hidden];
    }

    /**
     * Remembers that these records are different ones.
     *
     * @param list<int> $uids
     */
    public function markAsDifferent(string $table, array $uids): void
    {
        $different = $this->findDifferent();
        foreach ($this->buildPairs($table, $uids) as $pair) {
            $different[$pair] = true;
        }
        $this->registry->set(self::REGISTRY_NAMESPACE, self::REGISTRY_KEY, array_keys($different));
    }

    /**
     * @param list<int> $uids
     */
    public function unmarkAsDifferent(string $table, array $uids): void
    {
        $different = array_diff_key($this->findDifferent(), array_flip($this->buildPairs($table, $uids)));
        $this->registry->set(self::REGISTRY_NAMESPACE, self::REGISTRY_KEY, array_keys($different));
    }

    /**
     * Makes different spellings of a name comparable, for example "Müller" and "Mueller" or "Joseph" and "Josef".
     */
    private function normalize(string $name): string
    {
        $this->transliterator ??= \Transliterator::create('Any-Latin; de-ASCII; Latin-ASCII; Lower()');
        $name = (string)$this->transliterator?->transliterate($name);
        $letters = (string)preg_replace('/[^a-z0-9]+/', '', str_replace('ph', 'f', $name));

        // Only letters, because 1880 and 180 are different numbers, and no short names, because II and III are, too.
        return strlen($letters) < self::MIN_LENGTH ? $letters : (string)preg_replace('/([a-z])\1+/', '$1', $letters);
    }

    /**
     * @param array<int, array<string, mixed>> $rows Places with the same name
     * @return list<array<int, array<string, mixed>>>
     */
    private function splitPlaces(array $rows): array
    {
        // Complete places come first, so an incomplete one can be compared with all of them.
        uasort($rows, fn (array $left, array $right): int => $this->countValues($right) <=> $this->countValues($left));
        $groups = [];
        foreach ($rows as $uid => $row) {
            foreach ($groups as $index => $group) {
                if (!in_array(false, array_map(fn (array $other): bool => $this->isSamePlace($row, $other), $group), true)) {
                    $groups[$index][$uid] = $row;
                    continue 2;
                }
            }
            $groups[] = [$uid => $row];
        }

        return $groups;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function countValues(array $row): int
    {
        return count(array_filter(self::LOCATION_FIELDS, static fn (string $field): bool => (int)$row[$field] > 0));
    }

    /**
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     */
    private function isSamePlace(array $left, array $right): bool
    {
        foreach (self::LOCATION_FIELDS as $field) {
            if ((int)$left[$field] > 0 && (int)$right[$field] > 0 && (int)$left[$field] !== (int)$right[$field]) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns pairs of people with the same name, at least one more common fact and no contradiction.
     *
     * @param array<string, array<int, string>> $names Comparable names by table and uid
     * @param array<int, list<int>> $couples By uid of the partnership
     * @return list<array{rows: array<int, array<string, mixed>>, facts: list<string>}> Most common facts first
     */
    private function findPeople(FamilyTree $tree, array $names, array $couples): array
    {
        $rows = $this->fetchRows(RecordRelations::PERSON, $tree);
        $firstNames = [];
        foreach ($this->relations->findFirstNames() as $uid => $name) {
            $firstNames[$uid] = $names[RelatedRecords::TABLE_PREFIX . 'givennames'][$name] ?? '';
        }
        $partners = [];
        foreach ($couples as $couple) {
            if (count($couple) === 2) {
                $partners[$couple[0]][] = $couple[1];
                $partners[$couple[1]][] = $couple[0];
            }
        }

        $nameOfPerson = $peopleByName = [];
        foreach ($rows as $uid => $row) {
            $surname = $names[RelatedRecords::TABLE_PREFIX . 'surnames'][RecordRelations::parseUids($row['birth_name'])[0] ?? 0] ?? '';
            if ($surname !== '' && ($firstNames[$uid] ?? '') !== '') {
                $nameOfPerson[$uid] = $surname . ',' . $firstNames[$uid];
                $peopleByName[$nameOfPerson[$uid]][] = $uid;
            }
        }

        $pairs = [];
        foreach ($peopleByName as $uids) {
            foreach ($uids as $index => $left) {
                foreach (array_slice($uids, $index + 1) as $right) {
                    $facts = $this->findCommonFacts($rows[$left], $rows[$right], $nameOfPerson, $partners);
                    if ($facts !== []) {
                        $pairs[] = ['rows' => [$left => $rows[$left], $right => $rows[$right]], 'facts' => $facts];
                    }
                }
            }
        }
        usort($pairs, static fn (array $left, array $right): int => count($right['facts']) <=> count($left['facts']));

        return $pairs;
    }

    /**
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     * @param array<int, string> $names Comparable names of people
     * @param array<int, list<int>> $partners
     * @return list<string> Labels, empty if the people are different
     */
    private function findCommonFacts(array $left, array $right, array $names, array $partners): array
    {
        if ($left['gender'] !== '' && $right['gender'] !== '' && $left['gender'] !== $right['gender']) {
            return [];
        }

        $facts = [];
        foreach (self::EVENTS as $event) {
            [$leftYear, $rightYear] = [(int)$left[$event . '_year'], (int)$right[$event . '_year']];
            if ($leftYear === 0 || $rightYear === 0) {
                continue;
            }
            if (abs($leftYear - $rightYear) > self::MAX_YEARS || $this->isOtherDay($left, $right, $event)) {
                return [];
            }
            $facts[] = $event;
        }
        // Nobody dies before their birth: the dates of one of them have to fit the other one, too.
        foreach ([[$left, $right], [$right, $left]] as [$first, $second]) {
            if ((int)$first['birth_year'] > 0 && (int)$second['death_year'] > 0 && (int)$first['birth_year'] - self::MAX_YEARS > (int)$second['death_year']) {
                return [];
            }
        }

        foreach (['father', 'mother'] as $parent) {
            [$leftParent, $rightParent] = [(int)$left[$parent], (int)$right[$parent]];
            if ($leftParent === (int)$right['uid'] || $rightParent === (int)$left['uid']) {
                return [];
            }
            if ($leftParent === 0 || $rightParent === 0) {
                continue;
            }
            if (!$this->isSamePerson($leftParent, $rightParent, $names)) {
                return [];
            }
            $facts[] = $parent;
        }

        foreach ($partners[(int)$left['uid']] ?? [] as $leftPartner) {
            foreach ($partners[(int)$right['uid']] ?? [] as $rightPartner) {
                if ($this->isSamePerson($leftPartner, $rightPartner, $names)) {
                    $facts[] = 'partner';
                    break 2;
                }
            }
        }
        foreach (self::PLACE_FIELDS as $field) {
            if ((int)$left[$field] > 0 && (int)$left[$field] === (int)$right[$field]) {
                $facts[] = $field;
            }
        }

        return array_map(static fn (string $fact): string => $GLOBALS['LANG']->sL(self::LABELS . 'duplicates.fact.' . $fact), $facts);
    }

    /**
     * Returns whether both dates are complete and different.
     *
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     */
    private function isOtherDay(array $left, array $right, string $event): bool
    {
        $isOther = false;
        foreach (['day', 'month', 'year'] as $part) {
            [$leftValue, $rightValue] = [(int)$left[$event . '_' . $part], (int)$right[$event . '_' . $part]];
            if ($leftValue === 0 || $rightValue === 0) {
                return false;
            }
            $isOther = $isOther || $leftValue !== $rightValue;
        }

        return $isOther;
    }

    /**
     * Parents and partners can be entered twice, too. In this case, only their names are the same.
     *
     * @param array<int, string> $names
     */
    private function isSamePerson(int $left, int $right, array $names): bool
    {
        return $left === $right || (isset($names[$left], $names[$right]) && $names[$left] === $names[$right]);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, int> $uses
     * @param list<string> $facts
     * @return Group The most used record is the first one
     */
    private function buildGroup(string $table, array $rows, array $uses, bool $isDifferent, array $facts = []): array
    {
        $items = [];
        foreach ($rows as $uid => $row) {
            $items[] = [
                'uid' => $uid,
                'title' => BackendUtility::getRecordTitle($table, $row),
                'info' => $table === RecordRelations::PERSON ? '' : $this->describe($table, $row),
                'uses' => $uses[$uid] ?? 0,
            ];
        }
        usort($items, static fn (array $left, array $right): int => [$right['uses'], $left['uid']] <=> [$left['uses'], $right['uid']]);

        return ['key' => implode(',', array_keys($rows)), 'facts' => implode(', ', $facts), 'isDifferent' => $isDifferent, 'items' => $items];
    }

    /**
     * Returns the other texts of a record, because they can explain a difference.
     *
     * @param array<string, mixed> $row
     */
    private function describe(string $table, array $row): string
    {
        $texts = [];
        foreach ($GLOBALS['TCA'][$table]['columns'] as $field => $column) {
            $text = trim((string)($row[$field] ?? ''));
            if (in_array($column['config']['type'], ['input', 'text'], true) && $field !== self::NAME_FIELDS[$table] && $field !== 'label_name' && $text !== '') {
                $texts[] = $this->relations->getFieldLabel($table, $field) . ': ' . mb_strimwidth($text, 0, 100, '…');
            }
        }

        return implode(', ', $texts);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchRows(string $table, FamilyTree $tree): array
    {
        $folders = array_filter($this->relations->findLiveRecords($table), static fn (int $folder): bool => in_array($folder, $tree->folders, true));

        return $this->relations->fetchRows($table, array_keys($folders));
    }

    /**
     * @param list<int> $uids
     * @param array<string, true> $different
     */
    private function isDifferent(string $table, array $uids, array $different): bool
    {
        return array_diff_key(array_flip($this->buildPairs($table, $uids)), $different) === [];
    }

    /**
     * @param list<int> $uids
     * @return list<string>
     */
    private function buildPairs(string $table, array $uids): array
    {
        sort($uids);
        $pairs = [];
        foreach ($uids as $index => $left) {
            foreach (array_slice($uids, $index + 1) as $right) {
                $pairs[] = $table . ':' . $left . '-' . $right;
            }
        }

        return $pairs;
    }

    /**
     * @return array<string, true>
     */
    private function findDifferent(): array
    {
        return array_fill_keys((array)$this->registry->get(self::REGISTRY_NAMESPACE, self::REGISTRY_KEY, []), true);
    }
}
