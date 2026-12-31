<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

/**
 * Filter of the list of all changes in the backend module
 */
final readonly class ReviewFilter
{
    public const LIMITS = [50, 100, 200, 500, 1000];
    private const DEFAULT_LIMIT = 200;

    /**
     * @param int $editor Uid of the frontend user, 0 for all
     * @param int $reviewer Uid of the backend user, 0 for all
     * @param string $from First day (Y-m-d), or an empty string
     * @param string $to Last day (Y-m-d), or an empty string
     */
    private function __construct(
        public int $editor = 0,
        public int $reviewer = 0,
        public string $from = '',
        public string $to = '',
        public int $limit = self::DEFAULT_LIMIT
    ) {
    }

    /**
     * Creates the filter from request parameters. Invalid values are ignored.
     */
    public static function fromParameters(mixed $parameters): self
    {
        $parameters = array_filter(is_array($parameters) ? $parameters : [], is_scalar(...));
        $limit = (int)($parameters['limit'] ?? 0);

        return new self(
            max(0, (int)($parameters['editor'] ?? 0)),
            max(0, (int)($parameters['reviewer'] ?? 0)),
            self::normalizeDay((string)($parameters['from'] ?? '')),
            self::normalizeDay((string)($parameters['to'] ?? '')),
            in_array($limit, self::LIMITS, true) ? $limit : self::DEFAULT_LIMIT
        );
    }

    /**
     * Returns the parameters that differ from the default.
     *
     * @return array<string, int|string>
     */
    public function toParameters(): array
    {
        return array_diff_assoc(get_object_vars($this), get_object_vars(new self()));
    }

    /**
     * Returns the first second of the time range, or null if it has no beginning.
     */
    public function getStart(): ?int
    {
        return $this->from === '' ? null : (new \DateTimeImmutable($this->from))->getTimestamp();
    }

    /**
     * Returns the first second after the time range, or null if it has no end.
     */
    public function getEnd(): ?int
    {
        return $this->to === '' ? null : (new \DateTimeImmutable($this->to))->modify('+1 day')->getTimestamp();
    }

    private static function normalizeDay(string $day): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        return $date !== false && $date->format('Y-m-d') === $day ? $day : '';
    }
}
