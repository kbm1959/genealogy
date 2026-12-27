<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

/**
 * Removes hidden data from JPEG, PNG and WebP files, for example the position of the camera, without changing the photo
 * itself
 */
final class PhotoCleaner
{
    private const END_OF_IMAGE = 0xD9;
    private const START_OF_SCAN = 0xDA;
    private const COMMENT = 0xFE;
    /** Photo, transparency, colors, resolution and animation */
    private const PNG_CHUNKS = [
        'IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'cICP', 'sBIT', 'bKGD', 'pHYs', 'acTL', 'fcTL', 'fdAT',
    ];
    private const WEBP_CHUNKS = ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF', 'ICCP'];
    /** Bits in the header of a WebP file that announce EXIF and XMP data */
    private const WEBP_METADATA_FLAGS = 0x08 | 0x04;

    /**
     * Copies everything needed to display the photo. Data behind the end of the photo gets lost, too.
     *
     * @param int $type One of the constants IMAGETYPE_*
     * @return string|null Null if the file is damaged or has an unusual structure
     */
    public static function clean(string $data, int $type): ?string
    {
        return match ($type) {
            IMAGETYPE_JPEG => self::cleanJpeg($data),
            IMAGETYPE_PNG => self::cleanPng($data),
            IMAGETYPE_WEBP => self::cleanWebp($data),
            default => null,
        };
    }

    private static function cleanJpeg(string $data): ?string
    {
        if (!str_starts_with($data, "\xFF\xD8")) {
            return null;
        }

        $result = "\xFF\xD8";
        $position = 2;
        $length = strlen($data);
        while ($position + 1 < $length) {
            if ($data[$position] !== "\xFF") {
                return null;
            }
            $marker = ord($data[$position + 1]);
            if ($marker === 0xFF) {
                // Markers can be preceded by any number of these bytes.
                $position++;
                continue;
            }
            if ($marker === self::END_OF_IMAGE) {
                return $result . "\xFF\xD9";
            }
            if ($marker < 0xC0 || ($marker >= 0xD0 && $marker <= 0xD8) || $position + 4 > $length) {
                return null;
            }

            $segmentLength = 2 + unpack('n', $data, $position + 2)[1];
            if ($segmentLength < 4 || $position + $segmentLength > $length) {
                return null;
            }
            if (self::isNeeded($marker, substr($data, $position + 4, min(12, $segmentLength - 4)))) {
                $result .= substr($data, $position, $segmentLength);
            }
            $position += $segmentLength;

            if ($marker === self::START_OF_SCAN) {
                // The compressed photo follows. It ends at the next marker, except for those that are part of it.
                if (preg_match('/\xFF[^\x00\xD0-\xD7\xFF]/', $data, $matches, PREG_OFFSET_CAPTURE, $position) !== 1) {
                    return null;
                }
                $end = $matches[0][1];
                $result .= substr($data, $position, $end - $position);
                $position = $end;
            }
        }

        return null;
    }

    /**
     * A PNG file consists of chunks: length, name, data and checksum.
     */
    private static function cleanPng(string $data): ?string
    {
        $signature = "\x89PNG\r\n\x1A\n";
        if (!str_starts_with($data, $signature)) {
            return null;
        }

        $result = $signature;
        $position = strlen($signature);
        $length = strlen($data);
        while ($position + 12 <= $length) {
            $chunkLength = 12 + unpack('N', $data, $position)[1];
            $name = substr($data, $position + 4, 4);
            if ($position + $chunkLength > $length) {
                return null;
            }
            if (in_array($name, self::PNG_CHUNKS, true)) {
                $result .= substr($data, $position, $chunkLength);
            }
            if ($name === 'IEND') {
                return $result;
            }
            $position += $chunkLength;
        }

        return null;
    }

    /**
     * A WebP file has a header with its length, followed by chunks: name, length and data, filled up to an even length.
     */
    private static function cleanWebp(string $data): ?string
    {
        if (strlen($data) < 12 || !str_starts_with($data, 'RIFF') || substr($data, 8, 4) !== 'WEBP') {
            return null;
        }
        $length = 8 + unpack('V', $data, 4)[1];
        if ($length > strlen($data)) {
            return null;
        }

        $chunks = '';
        $position = 12;
        while ($position + 8 <= $length) {
            $name = substr($data, $position, 4);
            $size = unpack('V', $data, $position + 4)[1];
            if ($position + 8 + $size > $length) {
                return null;
            }
            $chunk = str_pad(substr($data, $position, 8 + $size), 8 + $size + $size % 2, "\0");
            if ($name === 'VP8X' && $size > 0) {
                $chunk[8] = chr(ord($chunk[8]) & ~self::WEBP_METADATA_FLAGS);
            }
            if (in_array($name, self::WEBP_CHUNKS, true)) {
                $chunks .= $chunk;
            }
            $position += strlen($chunk);
        }

        return $chunks === '' ? null : 'RIFF' . pack('V', 4 + strlen($chunks)) . 'WEBP' . $chunks;
    }

    private static function isNeeded(int $marker, string $start): bool
    {
        return match (true) {
            $marker === self::COMMENT => false,
            // Application data: only the basic header, the color profile and the color format matter for the display.
            $marker >= 0xE0 && $marker <= 0xEF => ($marker === 0xE0 && str_starts_with($start, "JFIF\0"))
                || ($marker === 0xE2 && $start === "ICC_PROFILE\0")
                || ($marker === 0xEE && str_starts_with($start, 'Adobe')),
            default => true,
        };
    }
}
