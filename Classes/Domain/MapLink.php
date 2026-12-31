<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain;

/**
 * Link to a position on OpenStreetMap
 */
final class MapLink
{
    public const ZOOM_HOUSE = 17;
    public const ZOOM_PLACE = 13;

    /**
     * Returns an empty string if a coordinate is missing or wrong.
     */
    public static function build(string $latitude, string $longitude, int $zoom): string
    {
        $latitude = Address::normalizeCoordinate($latitude);
        $longitude = Address::normalizeCoordinate($longitude);
        if (!Address::isCoordinate($latitude, 90) || !Address::isCoordinate($longitude, 180)) {
            return '';
        }

        return sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=%3$d/%1$s/%2$s', (float)$latitude, (float)$longitude, $zoom);
    }
}
