<?php

declare(strict_types=1);

use KBM\Genealogy\Editing\PhotoDate;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

ExtensionManagementUtility::addTCAcolumns('sys_file_metadata', [
    PhotoDate::FIELD => [
        'exclude' => true,
        'l10n_mode' => 'exclude',
        'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.photo.date',
        'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.photo.date.description',
        'config' => [
            'type' => 'input',
            'size' => 20,
            'max' => 20,
            'eval' => 'trim',
        ],
    ],
]);
ExtensionManagementUtility::addToAllTCAtypes('sys_file_metadata', PhotoDate::FIELD, '', 'after:description');

$GLOBALS['TCA']['sys_file_metadata']['columns']['title']['config']['required'] = true;
