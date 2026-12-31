<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

/**
 * A birthday or wedding day in a certain year
 */
final readonly class Occasion
{
    public const BIRTHDAY = 'birthday';
    public const WEDDING = 'wedding';
    public const CIVIL_WEDDING = 'civil';
    public const CHURCH_WEDDING = 'church';

    /**
     * @param \DateTimeImmutable $date The day of this year
     * @param \DateTimeImmutable $origin The day of the birth or wedding
     * @param list<string> $names One name, or both names of a couple
     * @param int $person For the link
     * @param list<string> $contacts Phone numbers and email addresses
     */
    public function __construct(
        public string $type,
        public \DateTimeImmutable $date,
        public \DateTimeImmutable $origin,
        public array $names,
        public int $person,
        public array $contacts
    ) {
    }

    public function getYears(): int
    {
        return (int)$this->date->format('Y') - (int)$this->origin->format('Y');
    }

    /**
     * Birthdays: 18, every 10 years, from 75 on every 5 years. Wedding days: every 10 years, 25, from 60 on every 5 years.
     */
    public function isRound(): bool
    {
        $years = $this->getYears();
        [$special, $everyFiveFrom] = $this->type === self::BIRTHDAY ? [18, 75] : [25, 60];

        return $years % 10 === 0 || $years === $special || ($years >= $everyFiveFrom && $years % 5 === 0);
    }
}
