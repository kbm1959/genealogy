<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\LivingAgeService;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Finds the birthdays and wedding days of living people for a subscription
 *
 * @phpstan-type Row array<string, mixed>
 */
final class OccasionFinder
{
    private const PERSON = RelatedRecords::TABLE_PREFIX . 'person';
    private const MARRIAGE = RelatedRecords::TABLE_PREFIX . 'marriage';
    private const EVENT = RelatedRecords::TABLE_PREFIX . 'event';
    private const WEDDING_EVENTS = ['civil_wedding' => Occasion::CIVIL_WEDDING, 'church_wedding' => Occasion::CHURCH_WEDDING];
    /** Couples with one of these events do not celebrate */
    private const END_EVENTS = ['separation', 'annulment'];
    private const DEATH_FIELDS = [
        'deceased', 'death_day', 'death_month', 'death_year', 'death_location',
        'burial_day', 'burial_month', 'burial_year', 'burial_location',
    ];
    private const CONTACT_FIELDS = ['phone', 'mobile', 'email'];
    private const CHUNK_SIZE = 1000;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly LivingAgeService $livingAgeService
    ) {
    }

    /**
     * @return list<Occasion> In both days and all days between them, ordered by date
     */
    public function find(Subscription $subscription, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $folders = array_values(array_unique(array_column($this->fetch(self::PERSON, 'uid', $subscription->people), 'pid')));
        $people = array_column($this->fetch(self::PERSON, 'pid', $folders), null, 'uid');
        $marriages = $this->findMarriages($people);

        $circle = $this->findCircle($subscription, $people);
        $maximumAges = array_combine($folders, array_map($this->livingAgeService->getMaximumAge(...), $folders));
        $alive = array_filter($people, fn (array $person): bool => $this->isAlive($person, $maximumAges[$person['pid']]));
        $occasions = [];
        $couples = array_filter($marriages, static fn (array $marriage): bool => isset($circle[$marriage['self']]) || isset($circle[$marriage['spouse']]));
        if ($subscription->withWeddings) {
            foreach ($couples as $marriage) {
                if (!isset($alive[$marriage['self']], $alive[$marriage['spouse']])) {
                    continue;
                }
                foreach ($this->findWeddings($marriage) as $type => $origin) {
                    foreach ($this->findAnniversaries($origin, $from, $to) as $date) {
                        $occasions[] = [$type, $date, $origin, [$marriage['self'], $marriage['spouse']]];
                    }
                }
            }
        }
        if ($subscription->withBirthdays) {
            if ($subscription->scope === Subscription::SCOPE_PARTNERS) {
                foreach ($couples as $marriage) {
                    $circle[$marriage['self']] = $circle[$marriage['spouse']] = true;
                }
            }
            foreach (array_intersect_key($alive, $circle) as $uid => $person) {
                $origin = $this->buildDate($person, 'birth');
                foreach ($origin === null ? [] : $this->findAnniversaries($origin, $from, $to) as $date) {
                    $occasions[] = [Occasion::BIRTHDAY, $date, $origin, [$uid]];
                }
            }
        }

        $names = $this->buildNames($people, $marriages, array_merge(...array_column($occasions, 3)));
        $occasions = array_map(
            static fn (array $occasion): Occasion => new Occasion(
                $occasion[0],
                $occasion[1],
                $occasion[2],
                array_map(static fn (int $uid): string => $names[$uid], $occasion[3]),
                $occasion[3][0],
                $subscription->withContacts && $occasion[0] === Occasion::BIRTHDAY
                    ? array_values(array_filter(array_map(static fn (string $field): string => trim((string)$people[$occasion[3][0]][$field]), self::CONTACT_FIELDS)))
                    : []
            ),
            $occasions
        );
        if ($subscription->onlyRound) {
            $occasions = array_values(array_filter($occasions, static fn (Occasion $occasion): bool => $occasion->isRound()));
        }
        usort($occasions, static fn (Occasion $left, Occasion $right): int => [$left->date, $left->names] <=> [$right->date, $right->names]);

        return $occasions;
    }

    /**
     * Returns the chosen people and, depending on the subscription, their progeny. Dead people are included, because
     * their children may be alive.
     *
     * @param array<int, Row> $people
     * @return array<int, true>
     */
    private function findCircle(Subscription $subscription, array $people): array
    {
        $circle = array_fill_keys(array_filter($subscription->people, static fn (int $uid): bool => isset($people[$uid])), true);
        if ($subscription->scope === Subscription::SCOPE_PEOPLE) {
            return $circle;
        }

        $children = [];
        foreach ($people as $uid => $person) {
            foreach (['father', 'mother'] as $parent) {
                $children[(int)$person[$parent]][] = $uid;
            }
        }
        $parents = array_keys($circle);
        for ($generation = 1; $parents !== [] && ($subscription->generations === 0 || $generation <= $subscription->generations); $generation++) {
            $next = [];
            foreach ($parents as $parent) {
                foreach ($children[$parent] ?? [] as $child) {
                    if (!isset($circle[$child])) {
                        $circle[$child] = true;
                        $next[] = $child;
                    }
                }
            }
            $parents = $next;
        }

        return $circle;
    }

    /**
     * The same rule as on the website, but every sign of a death counts.
     *
     * @param Row $person
     */
    private function isAlive(array $person, int $maximumAge): bool
    {
        foreach (self::DEATH_FIELDS as $field) {
            if ((int)$person[$field] !== 0) {
                return false;
            }
        }

        return !$person['hidden'] && ($person['address_in_use']
            || (int)$person['birth_year'] >= (int)date('Y') - $maximumAge);
    }

    /**
     * Returns the partnerships that still exist, as far as we know, with their wedding events.
     *
     * @param array<int, Row> $people
     * @return array<int, Row>
     */
    private function findMarriages(array $people): array
    {
        $marriages = [];
        foreach ($this->fetch(self::MARRIAGE) as $marriage) {
            $marriage['self'] = (int)$marriage['self'];
            $marriage['spouse'] = (int)$marriage['spouse'];
            if (isset($people[$marriage['self']], $people[$marriage['spouse']]) && !$marriage['hidden'] && !$marriage['divorced'] && (int)$marriage['divorce_year'] === 0) {
                $marriages[(int)$marriage['uid']] = [...$marriage, 'events' => []];
            }
        }
        foreach ($this->fetch(self::EVENT, 'marriage', array_keys($marriages)) as $event) {
            if (!$event['hidden'] && isset($marriages[(int)$event['marriage']])) {
                if (in_array($event['event_type'], self::END_EVENTS, true)) {
                    unset($marriages[(int)$event['marriage']]);
                } else {
                    $marriages[(int)$event['marriage']]['events'][] = $event;
                }
            }
        }

        return $marriages;
    }

    /**
     * Couples can have a civil and a church wedding.
     *
     * @param Row $marriage
     * @return array<string, \DateTimeImmutable> By type of the occasion
     */
    private function findWeddings(array $marriage): array
    {
        $weddings = [];
        if ($marriage['married']) {
            $weddings[$marriage['marriage_type'] ?: Occasion::WEDDING] = $this->buildDate($marriage, 'marriage');
        }
        foreach ($marriage['events'] as $event) {
            $type = self::WEDDING_EVENTS[$event['event_type']] ?? '';
            if ($type !== '') {
                $weddings[$type] ??= $this->buildDate($event, 'event');
            }
        }

        // Some couples have the same day for both.
        return array_unique(array_filter($weddings), SORT_REGULAR);
    }

    /**
     * Only exact and complete dates are of use.
     *
     * @param Row $row
     */
    private function buildDate(array $row, string $prefix): ?\DateTimeImmutable
    {
        [$day, $month, $year] = [(int)$row[$prefix . '_day'], (int)$row[$prefix . '_month'], (int)$row[$prefix . '_year']];

        return (int)$row[$prefix . '_precision'] === 0 && $year > 0 && checkdate($month, $day, $year)
            ? new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day))
            : null;
    }

    /**
     * @return list<\DateTimeImmutable>
     */
    private function findAnniversaries(\DateTimeImmutable $origin, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $dates = [];
        for ($year = max((int)$from->format('Y'), (int)$origin->format('Y') + 1); $year <= (int)$to->format('Y'); $year++) {
            $isLeapDay = $origin->format('m-d') === '02-29' && !checkdate(2, 29, $year);
            $date = new \DateTimeImmutable($year . '-' . ($isLeapDay ? '02-28' : $origin->format('m-d')));
            if ($date >= $from && $date <= $to) {
                $dates[] = $date;
            }
        }

        return $dates;
    }

    /**
     * Example: "Anna Muster (Sommer)" with the name of the marriage and the name at birth
     *
     * @param array<int, Row> $people
     * @param array<int, Row> $marriages
     * @param list<int> $uids
     * @return array<int, string>
     */
    private function buildNames(array $people, array $marriages, array $uids): array
    {
        $people = array_intersect_key($people, array_flip($uids));
        $surnameUids = array_map(static fn (array $person): int => (int)$person['birth_name'], $people);
        $marriedUids = [];
        foreach ($marriages as $marriage) {
            foreach (['self', 'spouse'] as $side) {
                $gender = $people[$marriage[$side]]['gender'] ?? '';
                if (in_array($gender, ['f', 'm'], true)) {
                    $marriedUids[$marriage[$side]] = (int)$marriage[$gender . '_marriage_name'] ?: $marriedUids[$marriage[$side]] ?? 0;
                }
            }
        }
        $surnames = array_column($this->fetch(RelatedRecords::TABLE_PREFIX . 'surnames', 'uid', [...array_values($surnameUids), ...array_values($marriedUids)]), 'sn_name', 'uid');
        $givenNames = $this->findGivenNames(array_keys($people));

        $names = [];
        foreach ($people as $uid => $person) {
            $surname = trim((string)($surnames[$surnameUids[$uid]] ?? ''));
            $marriedName = trim((string)($surnames[$marriedUids[$uid] ?? 0] ?? ''));
            $givenName = trim((string)$person['call_name']) ?: implode(' ', $givenNames[$uid] ?? []);
            $name = trim($givenName . ' ' . ($marriedName !== '' && $marriedName !== $surname ? $marriedName . ($surname === '' ? '' : ' (' . $surname . ')') : $surname));
            $names[$uid] = $name !== '' ? $name : (string)$person['label_name'];
        }

        return $names;
    }

    /**
     * @param list<int> $people
     * @return array<int, list<string>>
     */
    private function findGivenNames(array $people): array
    {
        $names = [];
        foreach (array_chunk($people, self::CHUNK_SIZE) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PERSON);
            $queryBuilder->getRestrictions()->removeAll();
            $rows = $queryBuilder
                ->select('mm.uid_local', 'name.gn_name')
                ->from('tx_genealogy_person_givennames_mm', 'mm')
                ->join('mm', RelatedRecords::TABLE_PREFIX . 'givennames', 'name', 'name.uid = mm.uid_foreign')
                ->where(
                    $queryBuilder->expr()->in('mm.uid_local', $queryBuilder->createNamedParameter($chunk, ArrayParameterType::INTEGER)),
                    $queryBuilder->expr()->eq('name.deleted', 0)
                )
                ->orderBy('mm.sorting')
                ->executeQuery();
            foreach ($rows->iterateAssociative() as $row) {
                $names[(int)$row['uid_local']][] = trim((string)$row['gn_name']);
            }
        }

        return $names;
    }

    /**
     * Returns live records in the default language, also hidden ones.
     *
     * @param list<int>|null $values Null for all records
     * @return list<Row>
     */
    private function fetch(string $table, string $field = '', ?array $values = null): array
    {
        $rows = [];
        foreach ($values === null ? [null] : array_chunk(array_values(array_unique($values)), self::CHUNK_SIZE) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $queryBuilder->select('*')->from($table)->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('t3ver_wsid', 0),
                $queryBuilder->expr()->lte('sys_language_uid', 0)
            )->orderBy('uid');
            if ($chunk !== null) {
                $queryBuilder->andWhere($queryBuilder->expr()->in($field, $queryBuilder->createNamedParameter($chunk, ArrayParameterType::INTEGER)));
            }
            $rows = [...$rows, ...$queryBuilder->executeQuery()->fetchAllAssociative()];
        }

        return $rows;
    }
}
