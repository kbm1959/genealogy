<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain;

/**
 * A date as the website shows it: one or two formatted dates and how precise they are
 */
final class DisplayDate
{
    public const EXACTLY = 'exactly';
    /** Only the start or the end of a timespan is known */
    public const SINCE = 'since';
    public const UNTIL = 'until';

    private const BETWEEN = 3;
    private const TIMESPAN = 7;

    /** By value of the field in the database. There is a label "tx_genealogy.precision.*" and an icon for each except for the first. */
    private const PRECISIONS = [self::EXACTLY, 'before', 'after', 'between', 'about', 'calculated', 'estimated', 'timespan'];

    private function __construct(
        public readonly string $precision,
        public readonly string $first,
        public readonly string $second = ''
    ) {
    }

    /**
     * @param int $precision Value of the field in the database
     * @param string $second Only used for periods
     * @return self|null Null without any date
     */
    public static function create(int $precision, string $first, string $second): ?self
    {
        $isPeriod = $precision === self::BETWEEN || $precision === self::TIMESPAN;
        if ($isPeriod && $first !== '' && $second !== '') {
            return new self(self::PRECISIONS[$precision], $first, $second);
        }
        if ($isPeriod && $second !== '') {
            return new self(self::UNTIL, $second);
        }
        if ($first === '') {
            return null;
        }

        return new self(match ($precision) {
            self::BETWEEN => 'about',
            self::TIMESPAN => self::SINCE,
            default => self::PRECISIONS[$precision] ?? self::EXACTLY,
        }, $first);
    }

    /**
     * @return list<string> All precisions with an icon
     */
    public static function getPrecisionsWithIcon(): array
    {
        return [...array_slice(self::PRECISIONS, 1), self::SINCE, self::UNTIL];
    }
}
