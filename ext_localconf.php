<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use KBM\Genealogy\Controller\PersonController;
use KBM\Genealogy\Controller\LocationController;

defined('TYPO3') || die();

//static function() {

ExtensionUtility::configurePlugin(
'genealogy',
'Person',
[
    PersonController::class => 'list, show',
],
// non-cacheable actions
[
],        
ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,        
);

ExtensionUtility::configurePlugin(
'genealogy',
'Location',
[
    LocationController::class => 'list',
],
// non-cacheable actions
[
],        
ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,        
);

//};
    // wizards
    // \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addPageTSConfig(
    //     'mod {
    //         wizards.newContentElement.wizardItems.plugins {
    //             elements {
    //                 person {
    //                     iconIdentifier = genealogy-person
    //                     title = LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_person.name
    //                     description = LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_person.description
    //                     tt_content_defValues {
    //                         CType = list
    //                         list_type = genealogy_person
    //                     }
    //                 }
    //             }
    //             show = *
    //         }
    //    }'
    // );