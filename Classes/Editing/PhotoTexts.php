<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Title, description and alternative text of a photo. The title is mandatory, the alternative text is filled automatically.
 */
final class PhotoTexts
{
    public const TABLE = 'sys_file_metadata';
    public const FIELDS = ['title', 'description', 'alternative'];

    /**
     * Returns the alternative text. An empty one becomes a copy of the description, or of the title if there is no
     * description. An earlier copy follows the changes of the other texts.
     *
     * @param array<string, mixed> $texts
     * @param array<string, mixed> $current Texts before the change
     */
    public static function completeAlternative(array $texts, array $current): string
    {
        $alternative = trim((string)($texts['alternative'] ?? ''));
        $currentAlternative = trim((string)($current['alternative'] ?? ''));
        $isCopy = $alternative === $currentAlternative && $alternative === self::createAlternative($current);

        return $alternative === '' || $isCopy ? self::createAlternative($texts) : $alternative;
    }

    /**
     * Returns the texts of a file in the default language with the uid of the record, or null if there is no record.
     *
     * @return array<string, mixed>|null
     */
    public static function findByFile(int $file): ?array
    {
        $row = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(self::TABLE)->select(
            ['uid', ...self::FIELDS],
            self::TABLE,
            ['file' => $file, 'sys_language_uid' => 0, 't3ver_wsid' => 0],
            [],
            [],
            1
        )->fetchAssociative();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $texts
     */
    private static function createAlternative(array $texts): string
    {
        return self::toLine((string)($texts['description'] ?? '')) ?: self::toLine((string)($texts['title'] ?? ''));
    }

    private static function toLine(string $value): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $value));
    }
}
