<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Domain\Model\Event;
use KBM\Genealogy\Domain\Model\FurtherName;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Model\Source;
use KBM\Genealogy\Domain\SourceDetails;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Finds the sources of the data on the page of a person
 *
 * Only call this for people and partners who are not hidden by the privacy policy.
 *
 * @phpstan-type SourceEntry array{title:string, link:string, details:string, page:string, quote:string, entryLink:string}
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
        $personRow = $this->fetchColumns('person', [$personUid], [...array_values(SourceDetails::LISTS['person']), 'source_general'])[$personUid] ?? [];
        $nameRows = $this->fetchColumns('furthername', $this->getUids($furtherNames), ['name_source']);

        // With one partner, it is clear whom a marriage is about.
        $hasSeveralPartners = count(array_filter(array_column($spouseGroups, 'spouse'))) > 1;
        // Without a marriage, the partner is hidden or unknown.
        $spouseGroups = array_values(array_filter($spouseGroups, static fn (array $group): bool => $group['marriage'] !== null));
        $marriages = array_column($spouseGroups, 'marriage');
        $marriageRows = $this->fetchColumns('marriage', $this->getUids($marriages), ['marriage_source', 'divorce_source']);
        $coupleEvents = array_map(static fn (array $group): array => $group['marriage']->getSortedEvents(), $spouseGroups);
        $eventRows = $this->fetchColumns('event', $this->getUids([...$events, ...array_merge(...$coupleEvents)]), ['event_source']);

        $uses = $this->findUses(['person' => [$personUid], 'marriage' => array_keys($marriageRows)]);

        $groups = [];
        $add = static function (string $key, string $label, string $detail, mixed $value, string $use) use (&$groups, $uses): void {
            $groups[] = [
                'key' => $key,
                'label' => $label,
                'detail' => $detail,
                'uids' => array_values(array_unique([...SourceDetails::parseUids($value), ...array_keys($uses[$use] ?? [])])),
                'uses' => $uses[$use] ?? [],
            ];
        };
        $add('name', '', '', $personRow['birth_name_source'] ?? '', 'person-' . $personUid . '-' . SourceDetails::NAME);
        foreach ($furtherNames as $name) {
            $add('', $name->getTypeLabel(), $name->getFullName(), $nameRows[(int)$name->getUid()]['name_source'] ?? '', 'furthername-' . $name->getUid() . '-');
        }
        foreach (['birth', 'baptism', 'death', 'burial'] as $event) {
            $add($event, '', '', $personRow[$event . '_source'] ?? '', 'person-' . $personUid . '-' . $event);
        }
        foreach ($events as $event) {
            $add('', $event->getLabel(), $event->getEventText(), $eventRows[(int)$event->getUid()]['event_source'] ?? '', 'event-' . $event->getUid() . '-');
        }
        foreach ($spouseGroups as $index => $group) {
            $partner = $hasSeveralPartners && $group['spouse'] !== null ? $group['spouse']['person']->getDisplayName() : '';
            foreach (['marriage', 'divorce'] as $event) {
                $add($event, '', $partner, $marriageRows[(int)$group['marriage']->getUid()][$event . '_source'] ?? '', 'marriage-' . $group['marriage']->getUid() . '-' . $event);
            }
            foreach ($coupleEvents[$index] as $event) {
                $add('', $event->getLabel(), $partner, $eventRows[(int)$event->getUid()]['event_source'] ?? '', 'event-' . $event->getUid() . '-');
            }
        }

        $sources = $this->findSources(array_values(array_unique(array_merge(...array_column($groups, 'uids')))));
        $result = [];
        foreach ($groups as ['key' => $key, 'label' => $label, 'detail' => $detail, 'uids' => $uids, 'uses' => $usesOfGroup]) {
            $entries = [];
            foreach ($uids as $uid) {
                // Hidden and deleted sources are missing.
                foreach (isset($sources[$uid]) ? $usesOfGroup[$uid] ?? [['page' => '', 'quote' => '', 'entryLink' => '']] : [] as $index => $use) {
                    // The description of the source is only needed once.
                    $entries[] = [...$sources[$uid], ...$use, ...($index === 0 ? [] : ['details' => ''])];
                }
            }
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
     * Returns the source details. The comment is not shown, because it is meant for the editors.
     *
     * @param array<string, list<int>> $owners Uids by table (without prefix)
     * @return array<string, array<int, list<array{page:string, quote:string, entryLink:string}>>> By key like
     *         "person-12-birth" or "event-5-" and uid of the source
     */
    private function findUses(array $owners): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(SourceDetails::TABLE);
        $conditions = [];
        foreach (array_filter($owners) as $owner => $uids) {
            $conditions[] = $queryBuilder->expr()->in($owner, $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER));
        }
        $rows = $queryBuilder
            ->select('*')
            ->from(SourceDetails::TABLE)
            ->where($queryBuilder->expr()->or(...$conditions), $queryBuilder->expr()->lte('sys_language_uid', 0))
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $uses = [];
        foreach ($rows as $row) {
            [$table, $uid] = SourceDetails::findRecord($row);
            $uses[$table . '-' . $uid . '-' . $row['fact']][(int)$row['source']][] = [
                'page' => trim((string)$row['page']),
                'quote' => trim((string)$row['quote']),
                'entryLink' => trim((string)$row['source_link']),
            ];
        }

        return $uses;
    }

    /**
     * @param list<int> $uids
     * @return array<int, array{title:string, link:string, details:string}> By uid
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
