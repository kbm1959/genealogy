<?php

declare(strict_types=1);

namespace KBM\Genealogy\Updates;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Editing\RelatedRecords;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/**
 * Turns the former field "Life location" and addresses that are not in use into events of the type "Residence"
 *
 * The field is not part of the extension any more, but its column stays in the database until somebody removes it with
 * "Analyze Database Structure". The wizard has to run before. It never changes the old column.
 *
 * @phpstan-type Residence array{text:string, place:int}
 * @phpstan-type Plan array{residences:list<Residence>, person:array<string, string>}
 */
final class LivingPlaceWizard implements UpgradeWizardInterface
{
    private const OLD_COLUMN = 'life_location';
    private const PERSON_TABLE = RelatedRecords::TABLE_PREFIX . 'person';
    private const EVENT_TABLE = RelatedRecords::TABLE_PREFIX . 'event';
    private const LOCATION_TABLE = RelatedRecords::TABLE_PREFIX . 'location';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly CacheManager $cacheManager
    ) {
    }

    public function getTitle(): string
    {
        return 'Genealogy: turn living places and former addresses into events';
    }

    public function getDescription(): string
    {
        return 'The field "Life location" of a person is replaced by events of the type "Residence". Addresses that are not in use '
            . 'become such events, too. Run this wizard before you remove the old column with "Analyze Database Structure".';
    }

    public function updateNecessary(): bool
    {
        return $this->buildPlans() !== [];
    }

    /**
     * @return list<class-string>
     */
    public function getPrerequisites(): array
    {
        return [];
    }

    public function executeUpdate(): bool
    {
        $plans = $this->buildPlans();
        $events = [];
        $this->getConnection()->transactional(function (Connection $connection) use ($plans, &$events): void {
            foreach ($plans as $uid => ['pid' => $folder, 'residences' => $residences, 'person' => $values]) {
                $sorting = (int)$connection->executeQuery('SELECT MAX(sorting) FROM ' . self::EVENT_TABLE . ' WHERE person = ? AND deleted = 0', [$uid])->fetchOne();
                foreach ($residences as $residence) {
                    $connection->insert(self::EVENT_TABLE, [
                        'pid' => RelatedRecords::getDataFolder($folder),
                        'person' => $uid,
                        'event_type' => Address::RESIDENCE,
                        'event_text' => $residence['text'],
                        'event_location' => $residence['place'] ?: '',
                        'sorting' => ++$sorting,
                        'crdate' => time(),
                        'tstamp' => time(),
                    ]);
                    $events[] = (int)$connection->lastInsertId();
                }
                // The time of the last change stays, because the website shows it.
                $connection->update(
                    self::PERSON_TABLE,
                    [...$values, 'events' => $connection->count('uid', self::EVENT_TABLE, ['person' => $uid, 'deleted' => 0])],
                    ['uid' => $uid]
                );
            }
        });

        $referenceIndex = GeneralUtility::makeInstance(ReferenceIndex::class);
        foreach ([self::PERSON_TABLE => array_keys($plans), self::EVENT_TABLE => $events] as $table => $uids) {
            foreach ($uids as $uid) {
                $referenceIndex->updateRefIndexTable($table, $uid);
            }
        }
        $this->cacheManager->flushCachesInGroup('pages');

        return true;
    }

    /**
     * Finds out what has to be done. People whose places are all known as event or address are missing.
     *
     * @return array<int, array{pid:int, residences:list<Residence>, person:array<string, string>}> By uid of the person
     */
    private function buildPlans(): array
    {
        $connection = $this->getConnection();
        $columns = array_change_key_case($connection->createSchemaManager()->listTableColumns(self::PERSON_TABLE));
        if (!isset($columns[self::OLD_COLUMN])) {
            return [];
        }

        $places = array_fill_keys($connection->select(['uid'], self::LOCATION_TABLE, ['deleted' => 0])->fetchFirstColumn(), true);
        $known = [];
        $rows = $connection->select(['person', 'event_text', 'event_location'], self::EVENT_TABLE, ['event_type' => Address::RESIDENCE, 'deleted' => 0])->iterateAssociative();
        foreach ($rows as $row) {
            $known[(int)$row['person']][] = ['text' => trim((string)$row['event_text']), 'place' => $this->parseUids($row['event_location'])[0] ?? 0];
        }

        $plans = [];
        $people = $connection->select(['*'], self::PERSON_TABLE, ['deleted' => 0, 'sys_language_uid' => 0], [], ['uid' => 'ASC'])->iterateAssociative();
        foreach ($people as $person) {
            $livingPlaces = array_values(array_filter($this->parseUids($person[self::OLD_COLUMN]), static fn (int $uid): bool => isset($places[$uid])));
            ['residences' => $residences, 'person' => $values] = $this->buildPlan($person, $livingPlaces, $known[(int)$person['uid']] ?? []);
            if ($residences !== [] || $values !== []) {
                $plans[(int)$person['uid']] = ['pid' => (int)$person['pid'], 'residences' => $residences, 'person' => $values];
            }
        }

        return $plans;
    }

    /**
     * @param array<string, mixed> $person
     * @param list<int> $livingPlaces
     * @param list<Residence> $known Residences that are already events of the person
     * @return Plan
     */
    private function buildPlan(array $person, array $livingPlaces, array $known): array
    {
        $street = trim((string)$person['address']);
        $city = $this->parseUids($person['city'])[0] ?? 0;
        $isInUse = (int)$person['address_in_use'] === 1;
        $values = $residences = [];

        if ($street !== '' && $city === 0 && count($livingPlaces) === 1) {
            // The only living place is the missing city of the address.
            $city = $livingPlaces[0];
            $values = $isInUse ? ['city' => (string)$city] : [];
        }
        if (!$isInUse && ($street !== '' || $city > 0)) {
            $text = Address::buildEventText($street, trim((string)$person['address_zip']));
            if (!in_array(['text' => $text, 'place' => $city], $known, true)) {
                $residences[] = $known[] = ['text' => $text, 'place' => $city];
            }
            $values = array_fill_keys(Address::FIELDS, '');
        }
        foreach ($livingPlaces as $place) {
            if (($isInUse && $place === $city) || in_array($place, array_column($known, 'place'), true)) {
                continue;
            }
            $residences[] = $known[] = ['text' => '', 'place' => $place];
        }

        return ['residences' => $residences, 'person' => $values];
    }

    /**
     * Older references contain the name of the table as prefix.
     *
     * @return list<int>
     */
    private function parseUids(mixed $references): array
    {
        $uids = array_map(
            static fn (string $reference): int => preg_match('/(\d+)$/', trim($reference), $matches) === 1 ? (int)$matches[1] : 0,
            explode(',', (string)$references)
        );

        return array_values(array_unique(array_filter($uids)));
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::PERSON_TABLE);
    }
}
