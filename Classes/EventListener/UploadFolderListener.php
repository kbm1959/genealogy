<?php

declare(strict_types=1);

namespace KBM\Genealogy\EventListener;

use KBM\Genealogy\Resource\MediaFolder;
use KBM\Genealogy\Service\MediaListService;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Resource\Event\AfterDefaultUploadFolderWasResolvedEvent;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\StorageRepository;

/**
 * Files uploaded in the backend form of a person are saved in the media folder of the family tree.
 *
 * If the user may not write there, TYPO3 uses its own folder for uploads.
 */
#[AsEventListener('genealogy/upload-folder')]
final class UploadFolderListener
{
    private const FIELDS = [
        DataFolderTsConfigListener::PERSON_TABLE => ['image', 'media'],
        'sys_file_reference' => [MediaListService::POSTER_FIELD],
    ];

    public function __construct(private readonly StorageRepository $storageRepository)
    {
    }

    public function __invoke(AfterDefaultUploadFolderWasResolvedEvent $event): void
    {
        if (!in_array($event->getFieldName(), self::FIELDS[$event->getTable()] ?? [], true)) {
            return;
        }
        [$storageUid, $path] = explode(':', MediaFolder::getIdentifier((int)$event->getPid()), 2) + [1 => '/'];
        $storage = $this->storageRepository->findByUid((int)$storageUid);
        if ($storage === null || !$storage->isOnline() || !$storage->isWritable()) {
            return;
        }
        try {
            $folder = $storage->hasFolder($path) ? $storage->getFolder($path) : $storage->createFolder($path);
            if ($folder instanceof Folder && $folder->checkActionPermission('write')) {
                $event->setUploadFolder($folder);
            }
        } catch (ResourceException) {
            return;
        }
    }
}
