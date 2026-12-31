<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

/**
 * A record "Notification": who gets emails about whom, and when
 */
final readonly class Subscription
{
    public const TABLE = 'tx_genealogy_domain_model_notification';
    public const SCOPE_PEOPLE = 0;
    public const SCOPE_PROGENY = 1;
    public const SCOPE_PARTNERS = 2;

    /**
     * @param list<int> $people
     * @param int $generations Maximum number of generations of the progeny, 0 for all
     * @param list<int> $daysBefore 0 for the day itself
     * @param int $detailPage Page of the website for links to people, 0 for no links
     * @param string $lastRun Last day that was checked (Y-m-d), or empty
     */
    public function __construct(
        public int $uid,
        public int $pid,
        public string $title,
        public bool $isActive,
        public string $recipientName,
        public string $recipientEmail,
        public string $language,
        public array $people,
        public int $scope,
        public int $generations,
        public bool $withBirthdays,
        public bool $withWeddings,
        public array $daysBefore,
        public bool $onlyRound,
        public bool $withContacts,
        public int $detailPage,
        public string $lastRun
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $parse = static fn (mixed $list): array => array_map(intval(...), array_values(array_filter(explode(',', (string)$list), is_numeric(...))));

        return new self(
            (int)$row['uid'],
            (int)$row['pid'],
            (string)$row['title'],
            !$row['hidden'],
            (string)$row['recipient_name'],
            (string)$row['recipient_email'],
            (string)$row['email_language'],
            $parse($row['people']),
            (int)$row['scope'],
            max(0, (int)$row['generations']),
            (bool)$row['birthdays'],
            (bool)$row['weddings'],
            $parse($row['days_before']),
            (bool)$row['only_round'],
            (bool)$row['show_contacts'],
            (int)$row['detail_page'],
            (string)$row['last_run']
        );
    }
}
