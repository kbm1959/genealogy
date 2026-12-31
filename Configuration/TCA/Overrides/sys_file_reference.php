<?php

declare(strict_types=1);

use KBM\Genealogy\Service\MediaListService;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

// Only the media files of a person show this field, see "media" in tx_genealogy_domain_model_person.php.
ExtensionManagementUtility::addTCAcolumns('sys_file_reference', [
    MediaListService::POSTER_FIELD => [
        'exclude' => true,
        'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.media.poster',
        'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.media.poster.description',
        'config' => [
            'type' => 'file',
            'appearance' => [
                'createNewRelationLinkTitle' => 'LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:images.addFileReference',
            ],
            'maxitems' => 1,
            'allowed' => 'common-image-types',
            // The website shows the texts of the media file, so a poster needs none.
            'overrideChildTca' => [
                'types' => [
                    FileType::IMAGE->value => ['showitem' => 'crop, --palette--;;filePalette'],
                    FileType::APPLICATION->value => ['showitem' => '--palette--;;filePalette'],
                ],
            ],
        ],
    ],
]);
