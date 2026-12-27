<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain;

use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Decides which people may be shown in the frontend.
 *
 * A person is visible if
 * - the year of death is known and at least "deathAgo" years ago, or
 * - the year of death is unknown and the year of birth is at least "birthAgo" years ago, or
 * - neither of the two years is known.
 *
 * Hidden people are still listed and counted, but without their data. Whether at least their name may be shown is
 * configurable.
 *
 * The rule exists in two forms that have to be kept in sync: as SQL constraint for searches and single people,
 * and as PHP check for people that are loaded anyway.
 */
final readonly class PrivacyPolicy
{
    public function __construct(
        private bool $enabled,
        private int $deathAgo,
        private int $birthAgo,
        private bool $showNames
    ) {
    }

    /**
     * Checks a person by birth and death year. Unknown years are 0.
     */
    public function isVisible(int $birthYear, int $deathYear): bool
    {
        if (!$this->enabled) {
            return true;
        }

        if ($deathYear > 0) {
            return $deathYear <= $this->getLatestDeathYear();
        }

        return $birthYear === 0 || $birthYear <= $this->getLatestBirthYear();
    }

    /**
     * Returns whether the names of hidden people may be shown.
     */
    public function showsNames(): bool
    {
        return $this->showNames;
    }

    /**
     * Restricts a query on the person table to visible people.
     *
     * @param string $tableAlias Alias of the person table in the query
     */
    public function applyTo(QueryBuilder $queryBuilder, string $tableAlias): void
    {
        if (!$this->enabled) {
            return;
        }

        $birthYear = $tableAlias . '.birth_year';
        $deathYear = $tableAlias . '.death_year';
        $expr = $queryBuilder->expr();
        $integer = static fn (int $value): string => $queryBuilder->createNamedParameter($value, ParameterType::INTEGER);

        $queryBuilder->andWhere(
            $expr->or(
                $expr->and(
                    $expr->gt($deathYear, $integer(0)),
                    $expr->lte($deathYear, $integer($this->getLatestDeathYear()))
                ),
                $expr->and(
                    $expr->eq($deathYear, $integer(0)),
                    // An unknown year of birth (0) is always early enough.
                    $expr->lte($birthYear, $integer(max(0, $this->getLatestBirthYear())))
                )
            )
        );
    }

    private function getLatestDeathYear(): int
    {
        return (int)date('Y') - $this->deathAgo;
    }

    private function getLatestBirthYear(): int
    {
        return (int)date('Y') - $this->birthAgo;
    }
}
