<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use KBM\Genealogy\Domain\SourceDetails;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Facts and titles of source details in the backend
 */
final class SourceDetailUserFunc
{
    private const TABLE_PREFIX = 'tx_genealogy_domain_model_';
    private const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_sourcedetail.';

    /**
     * Adds all sources of the person or partnership together with what they belong to, for example "Person: Birth – Hermeskeil".
     * New sources have to be saved first.
     *
     * @param array<string, mixed> $params
     */
    public function addItems(array &$params): void
    {
        $row = $params['row'] ?? [];
        $owner = substr((string)($params['inlineParentTableName'] ?? ''), strlen(self::TABLE_PREFIX));
        $ownerUid = (int)($params['inlineParentUid'] ?? 0);
        if (!in_array($owner, SourceDetails::OWNERS, true)) {
            $owner = (int)$this->readFirstValue($row['marriage'] ?? '') > 0 ? 'marriage' : 'person';
            $ownerUid = (int)$this->readFirstValue($row[$owner] ?? '');
        }
        $personUid = ($params['inlineTopMostParentTableName'] ?? '') === self::TABLE_PREFIX . 'person' ? (int)($params['inlineTopMostParentUid'] ?? 0) : 0;

        $choices = $ownerUid > 0 ? $this->findChoices($owner, $ownerUid) : [];
        $current = $this->readFirstValue($row['fact'] ?? '');
        $currentChoice = SourceDetails::parseChoice($current);
        if ($currentChoice !== null && !isset($choices[$current])) {
            // An existing value must stay in the list, otherwise the form shows it as invalid.
            $choices[$current] = $this->buildChoiceText($currentChoice);
        }
        $counts = array_count_values($choices);
        $ownerLabel = $this->buildOwnerLabel($owner, $ownerUid, $personUid);
        foreach ($choices as $choice => $text) {
            // Two events or two sources can have the same title.
            $params['items'][] = [
                'label' => $ownerLabel . ': ' . $text . ($counts[$text] > 1 ? ' (' . $this->buildNumber($choice) . ')' : ''),
                'value' => $choice,
            ];
        }
    }

    /**
     * Example: "Birth – Hermeskeil, 174/67"
     *
     * @param array<string, mixed> $params
     */
    public function buildRecordTitle(array &$params): void
    {
        $row = $params['row'] ?? [];
        if (!array_key_exists('page', $row) && (int)($row['uid'] ?? 0) > 0) {
            $row = BackendUtility::getRecord($params['table'], (int)$row['uid']) ?? $row;
        }
        // The form has the fact together with the source.
        $row = [...$row, ...SourceDetails::parseChoice($this->readFirstValue($row['fact'] ?? '')) ?? []];

        $params['title'] = implode(' – ', array_filter([$this->buildFactLabel($row), $this->buildText($row)], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Example: "Hermeskeil, 174/67"
     *
     * @param array<string, mixed> $row
     */
    public function buildText(array $row): string
    {
        $source = $row['source'] ?? 0;
        // The form has a list of related records here, the database a uid.
        $sourceUid = is_array($source) ? (int)($source[0]['uid'] ?? 0) : (int)$source;

        return implode(', ', array_filter([$this->findSourceTitle($sourceUid), trim((string)($row['page'] ?? ''))], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Example: "#50" for the event 50, otherwise the uid of the source
     */
    private function buildNumber(string $choice): string
    {
        $row = SourceDetails::parseChoice($choice) ?? [];
        [$table, $uid] = SourceDetails::findRecord($row);

        return '#' . ($table === '' ? $row['source'] ?? 0 : $uid);
    }

    /**
     * @return array<string, string> Text by choice, see {@see SourceDetails::buildChoice()}
     */
    private function findChoices(string $owner, int $ownerUid): array
    {
        $record = BackendUtility::getRecord(self::TABLE_PREFIX . $owner, $ownerUid) ?? [];
        $facts = [];
        foreach (SourceDetails::LISTS[$owner] as $fact => $field) {
            $facts[] = [['fact' => $fact], $record[$field] ?? ''];
        }
        foreach ($owner === 'person' ? ['furthername', 'event'] : ['event'] as $table) {
            foreach ($this->findChildren($table, $owner, $ownerUid) as $child) {
                $facts[] = [[$table => $child['uid']], $child[SourceDetails::LISTS[$table]['']]];
            }
        }

        $choices = [];
        foreach ($facts as [$fact, $sources]) {
            foreach (SourceDetails::parseUids($sources) as $source) {
                $row = [...$fact, 'source' => $source];
                if ($this->findSourceTitle($source) !== '') {
                    $choices[SourceDetails::buildChoice($row)] = $this->buildChoiceText($row);
                }
            }
        }

        return $choices;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findChildren(string $table, string $owner, int $ownerUid): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE_PREFIX . $table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder
            ->select('uid', SourceDetails::LISTS[$table][''])
            ->from(self::TABLE_PREFIX . $table)
            ->where(
                $queryBuilder->expr()->eq($owner, $queryBuilder->createNamedParameter($ownerUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function buildChoiceText(array $row): string
    {
        return $this->buildFactLabel($row) . ' – ' . $this->findSourceTitle((int)$row['source']);
    }

    /**
     * Example: "Birth" or "Event "Profession: Teacher, 1920""
     *
     * @param array<string, mixed> $row
     */
    private function buildFactLabel(array $row): string
    {
        [$table, $uid] = SourceDetails::findRecord($row);
        if (in_array($table, SourceDetails::CHILDREN, true)) {
            $record = BackendUtility::getRecord(self::TABLE_PREFIX . $table, $uid, '*', '', false);
            $title = $record === null ? '[' . $uid . ']' : BackendUtility::getRecordTitle(self::TABLE_PREFIX . $table, $record);

            return sprintf($this->translate('fact.' . $table), $title);
        }
        // The form has a list with one value here.
        $fact = $this->readFirstValue($row['fact'] ?? '');

        return $fact === '' ? '' : $this->translate('fact.' . $fact);
    }

    /**
     * Example: "Person" or "Partner Muster, Helene"
     *
     * @param int $personUid Person whose form is open, 0 if it is the form of the partnership
     */
    private function buildOwnerLabel(string $owner, int $ownerUid, int $personUid): string
    {
        $partner = '';
        if ($owner === 'marriage' && $personUid > 0 && $ownerUid > 0) {
            $marriage = BackendUtility::getRecord(self::TABLE_PREFIX . 'marriage', $ownerUid, 'self,spouse') ?? [];
            $people = [...SourceDetails::parseUids($marriage['self'] ?? ''), ...SourceDetails::parseUids($marriage['spouse'] ?? '')];
            $partnerUid = array_values(array_diff($people, [$personUid]))[0] ?? 0;
            $partner = $partnerUid === 0 ? '' : (string)(BackendUtility::getRecord(self::TABLE_PREFIX . 'person', $partnerUid, 'label_name')['label_name'] ?? '');
        }

        return trim($this->translate('owner.' . $owner) . ' ' . $partner);
    }

    private function findSourceTitle(int $uid): string
    {
        return $uid === 0 ? '' : trim((string)(BackendUtility::getRecord(self::TABLE_PREFIX . 'source', $uid, 'source')['source'] ?? ''));
    }

    /**
     * Select fields have a list of values in the form and a single value in the database.
     */
    private function readFirstValue(mixed $value): string
    {
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        return is_scalar($value) ? (string)$value : '';
    }

    private function translate(string $key): string
    {
        return $this->getLanguageService()->sL(self::LABELS . $key);
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
