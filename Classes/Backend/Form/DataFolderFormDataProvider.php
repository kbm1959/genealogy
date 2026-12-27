<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form;

use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;

/**
 * Relation fields to genealogy records: the button for a new record stores it in the data folder, the record browser
 * opens there. People belong to the main folder instead.
 *
 * TYPO3 has no page TSconfig for the folder of new records, except for a marker that needs a value for every field.
 */
final class DataFolderFormDataProvider implements FormDataProviderInterface
{
    public function addData(array $result): array
    {
        $mainFolder = (int)($result['pageTsConfig']['tx_genealogy.']['mainFolder'] ?? 0);
        $dataFolder = (int)($result['pageTsConfig']['tx_genealogy.']['dataFolder'] ?? 0);
        if ($dataFolder === 0) {
            return $result;
        }

        foreach ($result['processedTca']['columns'] as &$column) {
            $table = $column['config']['allowed'] ?? '';
            if (($column['config']['type'] ?? '') !== 'group' || !str_starts_with($table, 'tx_genealogy_domain_model_')) {
                continue;
            }

            $folder = $table === DataFolderTsConfigListener::PERSON_TABLE ? $mainFolder : $dataFolder;
            $column['config']['fieldControl']['addRecord']['options']['pid'] = $folder;
            $column['config']['elementBrowserEntryPoints']['_default'] = $folder;
        }

        return $result;
    }
}
