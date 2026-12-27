<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use Psr\Http\Message\UploadedFileInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\CommandUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Photos uploaded by editors, until the change is accepted
 *
 * The uploaded file itself is never kept, only a copy in the same format without hidden data like the position of the camera.
 * The size of the photo is not changed. Until the change is accepted, the files are in a folder that is not accessible
 * from the web.
 *
 * The file names are "<uid of the website user>-<random number>.<jpg, png or webp>", each with a small preview.
 */
final class PhotoUploads
{
    public const MAX_FILE_SIZE = 15 * 1024 * 1024;
    private const MAX_PIXELS = 60_000_000;
    private const MAX_FILES_PER_USER = 200;
    private const MAX_AGE = 86400;
    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    private const NAME_PATTERN = '/^(\d+)-[0-9a-f]{32}\.(jpg|png|webp)$/';
    private const PREVIEW_SUFFIX = '.preview';

    public function __construct(
        private readonly StorageRepository $storageRepository,
        private readonly ChangeRequestRepository $changeRequestRepository
    ) {
    }

    /**
     * Returns the maximum size of a file in bytes, which also depends on the configuration of PHP.
     */
    public static function getMaxFileSize(): int
    {
        return min(self::MAX_FILE_SIZE, GeneralUtility::getMaxUploadFileSize() * 1024);
    }

    /**
     * Returns whether a value is the name of an existing file uploaded by this user.
     */
    public function isOwnFile(string $name, int $userUid): bool
    {
        return preg_match(self::NAME_PATTERN, $name, $matches) === 1 && (int)$matches[1] === $userUid && is_file($this->getPath($name));
    }

    /**
     * Checks and converts an uploaded photo.
     *
     * @return array{name:string,date:string,error:string} The date comes from the camera, the error is a message key
     */
    public function store(UploadedFileInterface $upload, int $userUid): array
    {
        if (in_array($upload->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int)$upload->getSize() > self::MAX_FILE_SIZE) {
            return ['name' => '', 'date' => '', 'error' => 'photoSize'];
        }
        if ($upload->getError() !== UPLOAD_ERR_OK) {
            return ['name' => '', 'date' => '', 'error' => 'photoFailed'];
        }

        $this->removeUnusedFiles();
        $directory = $this->getDirectory();
        $date = '';
        if (count(glob($directory . $userUid . '-*.{jpg,png,webp}', GLOB_BRACE) ?: []) >= self::MAX_FILES_PER_USER) {
            return ['name' => '', 'date' => '', 'error' => 'tooMany'];
        }

        $name = '';
        $baseName = $userUid . '-' . bin2hex(random_bytes(16));
        $source = $directory . $baseName . '.upload';
        try {
            $upload->moveTo($source);
            // The type is determined by the content, not by the name or by what the browser says.
            [$width, $height, $type] = @getimagesize($source) ?: [0, 0, 0];
            if (!isset(self::TYPES[$type])) {
                return ['name' => '', 'date' => '', 'error' => 'photoType'];
            }
            if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
                return ['name' => '', 'date' => '', 'error' => 'photoSize'];
            }
            $name = $baseName . '.' . self::TYPES[$type];
            $date = PhotoDate::readFromFile($source);
            if (
                !$this->createPhoto($source, $type, $directory . $name)
                || !$this->createPreview($directory . $name, $type)
            ) {
                @unlink($directory . $name);

                return ['name' => '', 'date' => '', 'error' => 'photoFailed'];
            }
        } finally {
            @unlink($source);
        }

        return ['name' => $name, 'date' => $date, 'error' => ''];
    }

    /**
     * Returns the preview as data URI, because the file has no address. It is empty if the file was removed.
     */
    public function getPreview(string $name): string
    {
        $path = $this->getPath($name) . self::PREVIEW_SUFFIX;

        return preg_match(self::NAME_PATTERN, $name) === 1 && is_file($path)
            ? 'data:image/jpeg;base64,' . base64_encode((string)file_get_contents($path))
            : '';
    }

    /**
     * Copies a photo to the folder for photos of the family tree, after the change was accepted.
     */
    public function import(string $name, int $folder): File
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1 || !is_file($this->getPath($name))) {
            throw new \RuntimeException('The uploaded photo does not exist any more.', 1798390001);
        }

        $identifier = (string)(BackendUtility::getPagesTSconfig($folder)['tx_genealogy.']['photoFolder'] ?? '1:/genealogy/images/');
        [$storageUid, $path] = GeneralUtility::trimExplode(':', $identifier, false, 2) + [1 => '/'];
        $storage = $this->storageRepository->findByUid((int)$storageUid)
            ?? throw new \RuntimeException('The storage of tx_genealogy.photoFolder does not exist.', 1798390002);

        // The supervisor decided about the change. The folder is part of the configuration, so no file mount is needed.
        $evaluatePermissions = $storage->getEvaluatePermissions();
        $storage->setEvaluatePermissions(false);
        try {
            $targetFolder = $storage->hasFolder($path) ? $storage->getFolder($path) : $storage->createFolder($path);
            $file = $targetFolder instanceof Folder ? $storage->addFile(
                $this->getPath($name),
                $targetFolder,
                'photo-' . bin2hex(random_bytes(8)) . '.' . pathinfo($name, PATHINFO_EXTENSION),
                DuplicationBehavior::RENAME,
                false
            ) : null;
        } finally {
            $storage->setEvaluatePermissions($evaluatePermissions);
        }

        return $file instanceof File ? $file : throw new \RuntimeException('The photo could not be saved.', 1798390003);
    }

    /**
     * Deletes an imported photo if the change could not be saved.
     */
    public function discard(File $file): void
    {
        $storage = $file->getStorage();
        $evaluatePermissions = $storage->getEvaluatePermissions();
        $storage->setEvaluatePermissions(false);
        try {
            $storage->deleteFile($file);
        } finally {
            $storage->setEvaluatePermissions($evaluatePermissions);
        }
    }

    /**
     * Deletes photos that are not part of an open proposal. Photos of the last 24 hours are kept, because their form may
     * not be submitted yet.
     */
    public function removeUnusedFiles(): void
    {
        $oldFiles = array_filter(
            glob($this->getDirectory() . '*') ?: [],
            static fn (string $path): bool => (int)@filemtime($path) < time() - self::MAX_AGE
        );
        if ($oldFiles === []) {
            return;
        }

        $usedNames = array_flip($this->changeRequestRepository->findPhotosOfOpenProposals());
        foreach ($oldFiles as $path) {
            $name = preg_replace('/\.(preview|upload)$/', '', basename($path));
            if (!isset($usedNames[$name])) {
                @unlink($path);
            }
        }
    }

    /**
     * Creates the photo without hidden data. Width and height always stay the same.
     */
    private function createPhoto(string $source, int $type, string $target): bool
    {
        // Only cameras rotate photos this way, their format is JPEG.
        $mayBeRotated = $type === IMAGETYPE_JPEG
            && (!function_exists('exif_read_data') || (int)(@exif_read_data($source)['Orientation'] ?? 1) > 1);
        $photo = $mayBeRotated ? null : PhotoCleaner::clean((string)file_get_contents($source), $type);
        if ($photo !== null) {
            return file_put_contents($target, $photo) !== false && (@getimagesize($target)[2] ?? 0) === $type;
        }

        // Rotated photos are saved again with the same quality: ImageMagick keeps it by default, GraphicsMagick needs the
        // option.
        return $this->convert($source, $type, $target, $type, [
            '-auto-orient',
            '-strip',
            ...match ($type) {
                IMAGETYPE_JPEG => ['-define', 'jpeg:preserve-settings'],
                IMAGETYPE_WEBP => ['-quality', '95'],
                default => [],
            },
        ]);
    }

    /**
     * Creates a small JPEG file. Transparent parts become white.
     */
    private function createPreview(string $photo, int $type): bool
    {
        return $this->convert($photo, $type, $photo . self::PREVIEW_SUFFIX, IMAGETYPE_JPEG, [
            '-background', 'white', '-flatten', '-resize', '480x480>', '-strip', '-quality', '80',
        ]);
    }

    /**
     * @param list<string> $options
     */
    private function convert(string $source, int $sourceType, string $target, int $targetType, array $options): bool
    {
        $parameters = [
            self::TYPES[$sourceType] . ':' . $source . '[0]',
            ...$options,
            self::TYPES[$targetType] . ':' . $target,
        ];
        $command = CommandUtility::imageMagickCommand('convert', implode(' ', CommandUtility::escapeShellArguments($parameters)));
        $output = [];
        $returnValue = 1;
        CommandUtility::exec($command, $output, $returnValue);

        return $returnValue === 0 && (@getimagesize($target)[2] ?? 0) === $targetType;
    }

    private function getPath(string $name): string
    {
        return $this->getDirectory() . basename($name);
    }

    private function getDirectory(): string
    {
        $directory = Environment::getVarPath() . '/genealogy/photos/';
        if (!is_dir($directory)) {
            GeneralUtility::mkdir_deep($directory);
        }

        return $directory;
    }
}
