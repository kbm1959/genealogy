<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form;

use KBM\Genealogy\Editing\PhotoTexts;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;

/**
 * Form of a person: the title of a photo has to be entered if the file has none. {@see \KBM\Genealogy\Backend\PhotoTextsHook}
 * saves it in the file.
 */
final class PhotoTitleFormDataProvider implements FormDataProviderInterface
{
    public function addData(array $result): array
    {
        if (
            $result['tableName'] !== 'sys_file_reference'
            || $result['inlineParentTableName'] !== DataFolderTsConfigListener::PERSON_TABLE
            || !isset($result['processedTca']['columns']['title'])
            || trim((string)($result['databaseRow']['title'] ?? '')) !== ''
        ) {
            return $result;
        }
        $file = $result['databaseRow']['uid_local'] ?? 0;
        $file = is_array($file) ? $file[0]['uid'] ?? $file[0] ?? 0 : $file;
        $metadata = PhotoTexts::findByFile((int)$file);
        if ($metadata !== null && trim((string)$metadata['title']) === '') {
            // An empty value instead of null opens the field.
            $result['databaseRow']['title'] = '';
            $result['processedTca']['columns']['title']['config']['required'] = true;
        }

        return $result;
    }
}
