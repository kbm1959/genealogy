<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * Builds readable texts from dates, places and other related records
 */
trait DisplayTextTrait
{
    /**
     * Formats a partial date using available components.
     *
     * @param int $day
     * @param int $month
     * @param int $year
     * @return string
     */
    private function formatPartialDate(int $day, int $month, int $year): string
    {
        if ($day <= 0 && $month <= 0 && $year <= 0) {
            return '';
        }

        if ($day > 0 && $month > 0 && $year > 0) {
            return sprintf('%02d.%02d.%04d', $day, $month, $year);
        }

        if ($month > 0 && $year > 0) {
            return sprintf('%02d.%04d', $month, $year);
        }

        if ($year > 0) {
            return sprintf('%04d', $year);
        }

        if ($day > 0 && $month > 0) {
            return sprintf('%02d.%02d', $day, $month);
        }

        if ($month > 0) {
            return sprintf('%02d', $month);
        }

        return sprintf('%02d', $day);
    }

    /**
     * Builds location details from relation object. Unknown parts are left out, an unknown zip code is stored as 0.
     */
    private function buildLocationDetails(mixed $relation): string
    {
        $location = $this->resolveSingleRelatedItem($relation);
        if ($location === null) {
            return '';
        }

        $parts = [
            $this->readRelatedValue($location, 'getCity'),
            $location->getZip() > 0 ? (string)$location->getZip() : '',
            $this->readRelatedValue($location->getRegion(), 'getLocalName', 'getIsoCode'),
            $this->readRelatedValue($location->getCountry(), 'getShortNameLocal', 'getOfficialNameLocal', 'getIsoCodeA3'),
        ];

        return implode(', ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    /**
     * Reads a text from the first related object. The first getter with a non-empty result wins.
     */
    private function readRelatedValue(mixed $relation, string ...$getters): string
    {
        $item = $this->resolveSingleRelatedItem($relation);
        if ($item === null) {
            return '';
        }

        foreach ($getters as $getter) {
            $value = is_callable([$item, $getter]) ? trim((string)$item->$getter()) : '';
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Resolves first related object from relation variants.
     */
    private function resolveSingleRelatedItem(mixed $relation): ?object
    {
        if ($relation instanceof ObjectStorage) {
            foreach ($relation as $item) {
                return $item;
            }

            return null;
        }

        return is_object($relation) ? $relation : null;
    }
}
