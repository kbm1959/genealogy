<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Domain\Model\Event;
use KBM\Genealogy\Domain\Model\FurtherName;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Model\Source;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Finds the sources of the data on the page of a person
 *
 * Only call this for people and partners who are not hidden by the privacy policy.
 *
 * @phpstan-type SourceEntry array{title:string, link:string, details:string}
 * @phpstan-type SourceGroup array{key:string, label:string, detail:string, sources:list<SourceEntry>, text:string}
 * @phpstan-import-type SpouseChildrenGroup from FamilyGraphService
 */
final class SourceListService
{
    private const TABLE_PREFIX = 'tx_genealogy_domain_model_';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PersistenceManagerInterface $persistenceManager
    ) {
    }

    /**
     * Returns the sources grouped by what they belong to, in the order of the page. Each group has either the key of a
     * label or, for events and further names, a label.
     *
     * @param list<FurtherName> $furtherNames
     * @param list<Event> $events
     * @param list<SpouseChildrenGroup> $spouseGroups
     * @return list<SourceGroup>
     */
    public function build(Person $person, array $furtherNames, array $events, array $spouseGroups): array
    {
        $personUid = (int)$person->getUid();
        $personRow = $this->fetchColumns('person', [$personUid], ['birth_source', 'baptism_source', 'death_source', 'burial_source', 'source_general'])[$personUid] ?? [];
        $nameRows = $this->fetchColumns('furthername', $this->getUids($furtherNames), ['name_source']);

        // With one partner, it is clear whom a marriage is about.
        $hasSeveralPartners = count(array_filter(array_column($spouseGroups, 'spouse'))) > 1;
        // Without a marriage, the partner is hidden or unknown.
        $spouseGroups = array_values(array_filter($spouseGroups, static fn (array $group): bool => $group['marriage'] !== null));
        $marriages = array_column($spouseGroups, 'marriage');
        $marriageRows = $this->fetchColumns('marriage', $this->getUids($marriages), ['marriage_source', 'divorce_source']);
        $coupleEvents = array_map(static fn (array $group): array => $group['marriage']->getSortedEvents(), $spouseGroups);
        $eventRows = $this->fetchColumns('event', $this->getUids([...$events, ...array_merge(...$coupleEvents)]), ['event_source']);

        $groups = [];
        $add = function (string $key, string $label, string $detail, mixed $value) use (&$groups): void {
            $groups[] = ['key' => $key, 'label' => $label, 'detail' => $detail, 'uids' => $this->parseUids($value)];
        };
        foreach ($furtherNames as $name) {
            $add('', $name->getTypeLabel(), $name->getFullName(), $nameRows[(int)$name->getUid()]['name_source'] ?? '');
        }
        foreach (['birth', 'baptism', 'death', 'burial'] as $event) {
            $add($event, '', '', $personRow[$event . '_source'] ?? '');
        }
        foreach ($events as $event) {
            $add('', $event->getLabel(), $event->getEventText(), $eventRows[(int)$event->getUid()]['event_source'] ?? '');
        }
        foreach ($spouseGroups as $index => $group) {
            $partner = $hasSeveralPartners && $group['spouse'] !== null ? $group['spouse']['person']->getDisplayName() : '';
            foreach (['marriage', 'divorce'] as $event) {
                $add($event, '', $partner, $marriageRows[(int)$group['marriage']->getUid()][$event . '_source'] ?? '');
            }
            foreach ($coupleEvents[$index] as $event) {
                $add('', $event->getLabel(), $partner, $eventRows[(int)$event->getUid()]['event_source'] ?? '');
            }
        }

        $sources = $this->findSources(array_values(array_unique(array_merge(...array_column($groups, 'uids')))));
        $result = [];
        foreach ($groups as ['key' => $key, 'label' => $label, 'detail' => $detail, 'uids' => $uids]) {
            // Hidden and deleted sources are missing.
            $entries = array_values(array_filter(array_map(static fn (int $uid): ?array => $sources[$uid] ?? null, array_unique($uids))));
            if ($entries !== []) {
                $result[] = ['key' => $key, 'label' => $label, 'detail' => $detail, 'sources' => $entries, 'text' => ''];
            }
        }
        $text = trim((string)($personRow['source_general'] ?? ''));
        if ($text !== '') {
            $result[] = ['key' => 'general', 'label' => '', 'detail' => '', 'sources' => [], 'text' => $text];
        }

        return $result;
    }

    /**
     * @param array<Event|FurtherName|\KBM\Genealogy\Domain\Model\Marriage> $records
     * @return list<int>
     */
    private function getUids(array $records): array
    {
        return array_values(array_map(static fn (object $record): int => (int)$record->getUid(), $records));
    }

    /**
     * @param list<int> $uids
     * @param non-empty-list<string> $columns
     * @return array<int, array<string, mixed>> By uid
     */
    private function fetchColumns(string $table, array $uids, array $columns): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_PREFIX . $table);
        $rows = $queryBuilder
            ->select('uid', ...$columns)
            ->from(self::TABLE_PREFIX . $table)
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)))
            ->executeQuery()
            ->fetchAllAssociative();

        return array_column($rows, null, 'uid');
    }

    /**
     * Reads lists like "12,13" or "tx_genealogy_domain_model_source_12". An empty list can be stored as 0.
     *
     * @return list<int>
     */
    private function parseUids(mixed $value): array
    {
        preg_match_all('/(\d+)\s*(?:,|$)/', (string)$value, $matches);

        return array_values(array_filter(array_map(intval(...), $matches[1])));
    }

    /**
     * @param list<int> $uids
     * @return array<int, SourceEntry> By uid
     */
    private function findSources(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $query = $this->persistenceManager->createQueryForType(Source::class);
        $query->getQuerySettings()->setRespectStoragePage(false)->setRespectSysLanguage(false);
        $sources = [];
        foreach ($query->matching($query->in('uid', $uids))->execute() as $source) {
            $title = trim((string)$source->getSource());
            if ($title !== '') {
                $sources[(int)$source->getUid()] = ['title' => $title, 'link' => trim((string)$source->getSourceLink()), 'details' => $this->describe($source)];
            }
        }

        return $sources;
    }

    /**
     * Author, publication, archive and call number. The comment is not shown, because it is meant for the editors.
     */
    private function describe(Source $source): string
    {
        $archive = trim((string)$source->getArchive());
        $callNumber = trim((string)$source->getCallNumber());
        $parts = [
            trim((string)$source->getAuthor()),
            trim((string)preg_replace('/\s+/u', ' ', (string)$source->getPublication())),
            $archive !== '' && $callNumber !== '' ? $archive . ' (' . $callNumber . ')' : $archive . $callNumber,
        ];

        return implode(', ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }
}
