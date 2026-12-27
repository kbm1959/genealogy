<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

/**
 * Date of a photo as text: "24.12.1985", "12.1985", "1985", or approximately "ca. 1985"
 */
final class PhotoDate
{
    /** Field in "sys_file_metadata" */
    public const FIELD = 'tx_genealogy_date';

    private const APPROXIMATE = 'ca. ';

    /**
     * Returns the date in the usual form, an empty string for an empty value, or null if the date is not possible.
     */
    public static function normalize(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $date = (string)preg_replace('/^(ca\.?|circa|um|about|~)\s*/iu', '', $value, 1, $count);
        $prefix = $count > 0 ? self::APPROXIMATE : '';
        if (preg_match('/^(?:(?:(\d{1,2})\.\s*)?(\d{1,2})\.\s*)?(\d{4})$/', $date, $matches) === 1) {
            [, $day, $month, $year] = array_map(intval(...), $matches);
        } elseif (preg_match('/^(\d{4})-(\d{1,2})(?:-(\d{1,2}))?$/', $date, $matches) === 1) {
            [$year, $month, $day] = [(int)$matches[1], (int)$matches[2], (int)($matches[3] ?? 0)];
        } else {
            return null;
        }

        $hasMonth = preg_match('/^\d{4}$/', $date) !== 1;
        $hasDay = preg_match('/\d+\D+\d+\D+\d+/', $date) === 1;
        if ($year < 1800 || !checkdate($hasMonth ? $month : 1, $hasDay ? $day : 1, $year)) {
            return null;
        }
        if (sprintf('%04d%02d%02d', $year, $month, $day) > date('Ymd')) {
            return null;
        }

        return $prefix . ($hasDay ? sprintf('%02d.', $day) : '') . ($hasMonth ? sprintf('%02d.', $month) : '') . $year;
    }

    /**
     * Returns the day a digital camera took the photo, or an empty string.
     *
     * The other dates in EXIF data are not used: they say when a photo was scanned or edited.
     */
    public static function readFromFile(string $path): string
    {
        if (!function_exists('exif_read_data') || (@getimagesize($path)[2] ?? 0) !== IMAGETYPE_JPEG) {
            return '';
        }

        $date = @exif_read_data($path)['DateTimeOriginal'] ?? '';

        return is_string($date) && preg_match('/^(\d{4}):(\d{2}):(\d{2})/', $date, $matches) === 1
            ? self::normalize($matches[3] . '.' . $matches[2] . '.' . $matches[1]) ?? ''
            : '';
    }
}
