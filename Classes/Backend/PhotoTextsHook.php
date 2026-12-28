<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Editing\PhotoTexts;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Hook of DataHandler for the texts of photos
 */
final class PhotoTextsHook
{
    private const REFERENCE_TABLE = 'sys_file_reference';

    /**
     * Fills an empty alternative text.
     *
     * @param array<string, mixed> $values
     */
    public function processDatamap_preProcessFieldArray(array &$values, string $table, string|int $id): void
    {
        if ($table !== PhotoTexts::TABLE || array_intersect_key($values, array_flip(PhotoTexts::FIELDS)) === []) {
            return;
        }
        $current = is_numeric($id) ? BackendUtility::getRecord($table, (int)$id) ?? [] : [];
        $alternative = PhotoTexts::completeAlternative([...$current, ...$values], $current);
        if ($alternative !== (string)($values['alternative'] ?? $current['alternative'] ?? '')) {
            $values['alternative'] = $alternative;
        }
    }

    /**
     * Texts entered in the form of a person for a photo without title are saved in the file. So they are the same for all
     * people with this photo, like those entered on the website.
     */
    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        foreach ($dataHandler->datamap[self::REFERENCE_TABLE] ?? [] as $id => $values) {
            if (trim((string)($values['title'] ?? '')) === '') {
                continue;
            }
            $uid = (int)(is_numeric($id) ? $id : $dataHandler->substNEWwithIDs[$id] ?? 0);
            $reference = BackendUtility::getRecord(self::REFERENCE_TABLE, $uid);
            if (
                $reference === null || $reference['tablenames'] !== DataFolderTsConfigListener::PERSON_TABLE
                || (int)$reference['sys_language_uid'] > 0 || (int)$reference['t3ver_wsid'] > 0
                || trim((string)$reference['title']) === ''
            ) {
                continue;
            }
            $metadata = PhotoTexts::findByFile((int)$reference['uid_local']);
            if ($metadata === null || trim((string)$metadata['title']) !== '') {
                continue;
            }

            $texts = array_filter(
                array_intersect_key($reference, array_flip(PhotoTexts::FIELDS)),
                static fn (mixed $text, string $field): bool => trim((string)$text) !== '' && trim((string)$metadata[$field]) === '',
                ARRAY_FILTER_USE_BOTH
            );
            $this->save($dataHandler, PhotoTexts::TABLE, (int)$metadata['uid'], $texts);
            // Without the permission for the file, the texts stay at the person.
            $saved = PhotoTexts::findByFile((int)$reference['uid_local']) ?? [];
            $moved = array_filter(
                $texts,
                static fn (mixed $text, string $field): bool => trim((string)($saved[$field] ?? '')) === trim((string)$text),
                ARRAY_FILTER_USE_BOTH
            );
            if ($moved !== []) {
                $this->save($dataHandler, self::REFERENCE_TABLE, $uid, array_fill_keys(array_keys($moved), null));
            }
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    private function save(DataHandler $parent, string $table, int $uid, array $values): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([$table => [$uid => $values]], [], $parent->BE_USER);
        $dataHandler->process_datamap();
    }
}
