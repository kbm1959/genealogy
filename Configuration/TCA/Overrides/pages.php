<?php

declare(strict_types=1);

use KBM\Genealogy\Backend\FolderIcon;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

ExtensionManagementUtility::addTCAcolumns('pages', [
    DataFolderTsConfigListener::FIELD => [
        'exclude' => true,
        'l10n_mode' => 'exclude',
        'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:pages.tx_genealogy_data_folder',
        'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:pages.tx_genealogy_data_folder.description',
        'config' => [
            'type' => 'group',
            'allowed' => 'pages',
            'size' => 1,
            'maxitems' => 1,
            'relationship' => 'manyToOne',
            'elementBrowserEntryPoints' => ['_default' => '###CURRENT_PID###'],
        ],
    ],
]);
ExtensionManagementUtility::addToAllTCAtypes(
    'pages',
    '--div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:pages.tabs.genealogy, ' . DataFolderTsConfigListener::FIELD,
    (string)PageRepository::DOKTYPE_SYSFOLDER
);
// Another extension can have such a function, too. There is only one.
$GLOBALS['TCA']['pages']['ctrl']['typeicon_classes']['userFunc'] ??= FolderIcon::class . '->getIdentifier';
