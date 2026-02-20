<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die();

/**
 * Shared FlexForm contract used by frontend migration plugins.
 */
$frontendContractFlexForm = 'FILE:EXT:genealogy/Configuration/FlexForms/FrontendContract.xml';

/**
 * CType list used by genealogy frontend plugins.
 */
$genealogyPluginCTypes = 'genealogy_topicindex,genealogy_personlist,genealogy_familydetail,genealogy_lineage';

/**
 * Internal list of all genealogy plugin CTypes.
 *
 * @var list<string>
 */
$genealogyPluginCTypeList = [
    'genealogy_topicindex',
    'genealogy_personlist',
    'genealogy_familydetail',
    'genealogy_lineage',
];

// Milestone 1A: dedicated frontend entry points.
// Surname/topic index entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'TopicIndex',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.topicIndex.title',
    'gy-surname-icon',
    'plugins',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.topicIndex.description'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_topicindex');

// Filtered person list entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'PersonList',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.personList.title',
    'gy-person-icon',
    'plugins',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.personList.description'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_personlist');

// Person family detail entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'FamilyDetail',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.familyDetail.title',
    'gy-person-icon',
    'plugins',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.familyDetail.description'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_familydetail');

// Lineage views entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'Lineage',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.lineage.title',
    'gy-person-icon',
    'plugins',
    'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:plugin.lineage.description'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_lineage');

ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    'pi_flexform',
    $genealogyPluginCTypes,
    'after:headers'
);

/**
 * Ensure a stable FormEngine layout for CType-based plugins including a visible
 * plugin tab with FlexForm fields.
 */
foreach ($genealogyPluginCTypeList as $genealogyPluginCType) {
    $GLOBALS['TCA']['tt_content']['types'][$genealogyPluginCType]['showitem'] =
        '--palette--;;general,'
        . '--palette--;;headers,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:plugin,pi_flexform,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:appearance,--palette--;;frames,--palette--;;appearanceLinks,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:categories,categories,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language,--palette--;;language,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,--palette--;;hidden,--palette--;;access,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:notes,rowDescription,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:extended';
}