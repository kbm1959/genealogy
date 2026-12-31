<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain;

/**
 * Rules for the address of a person
 *
 * The address consists of a street, a place and optional details that take precedence over those of the place: the zip
 * code, because a city can have many of them, and the coordinates of the house.
 */
final class Address
{
    /** Columns of the person, without the mark "address in use" */
    public const FIELDS = ['address', 'address_zip', 'city', 'address_latitude', 'address_longitude'];
    public const COORDINATES = ['address_latitude' => 90, 'address_longitude' => 180];
    /** Type of the event for a former address, see {@see \KBM\Genealogy\Service\EventTypeService} */
    public const RESIDENCE = 'residence';

    private const MAX_EVENT_TEXT = 255;

    /**
     * Returns a coordinate with a point as decimal separator. Everything else stays as it is.
     */
    public static function normalizeCoordinate(string $value): string
    {
        $value = trim($value);

        return preg_match('/^[+-]?\d{1,3},\d+$/', $value) === 1 ? str_replace(',', '.', $value) : $value;
    }

    /**
     * @param int $limit 90 for latitudes, 180 for longitudes
     */
    public static function isCoordinate(string $value, int $limit): bool
    {
        return preg_match('/^[+-]?\d{1,3}(\.\d+)?$/', $value) === 1 && abs((float)$value) <= $limit;
    }

    /**
     * Returns the addresses that become events of the type "Residence", because the address of a person is always the current one:
     * an address that is not in use, and the old address if the person has moved to another one.
     *
     * @param array<string, string> $old Values by column, the place as uid or text
     * @param array<string, string> $new
     * @param bool $hasMoved Whether a different address is a new one. Otherwise it is a correction of the old one.
     * @return list<array<string, string>>
     */
    public static function findFormer(array $old, array $new, bool $hasMoved): array
    {
        $former = $hasMoved && self::exists($old) && self::isDifferent($old, $new) ? [$old] : [];
        if (self::isOutOfUse($new)) {
            $former[] = $new;
        }

        return $former;
    }

    /**
     * @param array<string, string> $address
     */
    public static function isOutOfUse(array $address): bool
    {
        return self::exists($address) && $address['address_in_use'] !== '1';
    }

    /**
     * A place without a street is an address, too. Coordinates do not matter, they only make an address more precise.
     *
     * @param array<string, string> $address
     */
    private static function exists(array $address): bool
    {
        return $address['address'] !== '' || $address['city'] !== '';
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $new
     */
    public static function isDifferent(array $old, array $new): bool
    {
        foreach (['address', 'address_zip', 'city'] as $field) {
            if ($old[$field] !== $new[$field]) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns whether the new address still has the coordinates of the old one.
     *
     * @param array<string, string> $old
     * @param array<string, string> $new
     */
    public static function hasOldCoordinates(array $old, array $new): bool
    {
        $coordinates = array_flip(array_keys(self::COORDINATES));
        $oldCoordinates = array_intersect_key($old, $coordinates);

        return implode('', $oldCoordinates) !== '' && self::isDifferent($old, $new) && $oldCoordinates == array_intersect_key($new, $coordinates);
    }

    /**
     * Returns the text of the event for a former address, for example "Hauptstr. 5, 66121". The place is not part of it.
     */
    public static function buildEventText(string $street, string $zip): string
    {
        $lines = array_filter(array_map(trim(...), [...explode("\n", $street), $zip]), static fn (string $line): bool => $line !== '');

        return mb_substr(implode(', ', $lines), 0, self::MAX_EVENT_TEXT);
    }
}
