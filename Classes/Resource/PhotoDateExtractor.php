<?php

declare(strict_types=1);

namespace KBM\Genealogy\Resource;

use KBM\Genealogy\Editing\PhotoDate;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Resource\Index\ExtractorInterface;

/**
 * Fills the date of photos uploaded in the backend from their EXIF data
 */
final class PhotoDateExtractor implements ExtractorInterface
{
    public function getFileTypeRestrictions(): array
    {
        return [FileType::IMAGE->value];
    }

    public function getDriverRestrictions(): array
    {
        return [];
    }

    public function getPriority(): int
    {
        return 50;
    }

    public function getExecutionPriority(): int
    {
        return 50;
    }

    public function canProcess(File $file): bool
    {
        // A date that was entered by hand is never replaced.
        return in_array(strtolower($file->getExtension()), ['jpg', 'jpeg'], true)
            && (string)($file->getMetaData()->get()[PhotoDate::FIELD] ?? '') === '';
    }

    /**
     * @return array<string, string>
     */
    public function extractMetaData(File $file, array $previousExtractedData = []): array
    {
        $date = PhotoDate::readFromFile($file->getForLocalProcessing(false));

        return $date === '' ? [] : [PhotoDate::FIELD => $date];
    }
}
