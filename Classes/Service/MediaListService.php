<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Editing\PhotoDate;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;

/**
 * Additional media files of a person with their posters
 *
 * @phpstan-type MediaItem array{file:FileReference, url:string, title:string, description:string, date:string, size:int, poster:FileReference|null, isPlayer:bool}
 */
final class MediaListService
{
    /** Field of sys_file_reference with the poster of a media file */
    public const POSTER_FIELD = 'tx_genealogy_poster';

    public function __construct(
        private readonly FileRepository $fileRepository,
        private readonly OnlineMediaHelperRegistry $onlineMediaHelperRegistry
    ) {
    }

    /**
     * Returns the files that exist, in their order.
     *
     * @return list<MediaItem>
     */
    public function build(Person $person): array
    {
        $items = [];
        foreach ($person->getMedia() as $media) {
            $file = $media->getOriginalResource();
            $url = (string)$file->getPublicUrl();
            if ($url === '' || $file->getOriginalFile()->isMissing()) {
                continue;
            }
            $poster = $this->findPoster($file);
            // The file of a video on YouTube or Vimeo only contains its number, so its size says nothing.
            $isOnline = $this->onlineMediaHelperRegistry->hasOnlineMediaHelper($file->getExtension());
            $title = trim($file->getTitle()) ?: $file->getName();
            $description = trim($file->getDescription());
            $items[] = [
                'file' => $file,
                'url' => $url,
                'title' => $title,
                'description' => $description === $title ? '' : $description,
                'date' => trim((string)($file->getProperties()[PhotoDate::FIELD] ?? '')),
                'size' => $isOnline ? 0 : $file->getSize(),
                'poster' => $poster,
                'isPlayer' => $poster === null && in_array($file->getType(), [FileType::AUDIO->value, FileType::VIDEO->value], true),
            ];
        }

        return $items;
    }

    private function findPoster(FileReference $file): ?FileReference
    {
        foreach ($this->fileRepository->findByRelation('sys_file_reference', self::POSTER_FIELD, $file->getUid()) as $poster) {
            if ($poster instanceof FileReference && !$poster->getOriginalFile()->isMissing()) {
                return $poster;
            }
        }

        return null;
    }
}
