<?php

declare(strict_types=1);

namespace KBM\Genealogy\Resource;

use TYPO3\CMS\Backend\Utility\BackendUtility;

/**
 * Folder for the photos and other media files of a family tree, page TSconfig tx_genealogy.mediaFolder
 */
final class MediaFolder
{
    public const DEFAULT = '1:/genealogy/images/';

    /**
     * Returns the uid of the file storage and the path, for example "1:/genealogy/images/".
     *
     * @param int $page Folder of a family tree, 0 for the general configuration
     */
    public static function getIdentifier(int $page): string
    {
        return trim((string)(BackendUtility::getPagesTSconfig($page)['tx_genealogy.']['mediaFolder'] ?? '')) ?: self::DEFAULT;
    }
}
