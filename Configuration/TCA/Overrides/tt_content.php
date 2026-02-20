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
$genealogyPluginCTypes = 'genealogy_topicindex,genealogy_personlist,genealogy_familydetail,genealogy_lineage,genealogy_person,genealogy_surnames,genealogy_location';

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
    'genealogy_person',
    'genealogy_surnames',
    'genealogy_location',
];

// Milestone 1A: dedicated frontend entry points.
// Surname/topic index entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'TopicIndex',
    'Genealogy Topic Index',
    'gy-surname-icon',
    'plugins',
    'Dedicated FE entry point for surname/topic index views.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_topicindex');

// Filtered person list entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'PersonList',
    'Genealogy Person List',
    'gy-person-icon',
    'plugins',
    'Dedicated FE entry point for filtered person list views.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_personlist');

// Person family detail entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'FamilyDetail',
    'Genealogy Family Detail',
    'gy-person-icon',
    'plugins',
    'Dedicated FE entry point for person family detail rendering.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_familydetail');

// Lineage views entry point.
ExtensionUtility::registerPlugin(
    'genealogy',
    'Lineage',
    'Genealogy Lineage Views',
    'gy-person-icon',
    'plugins',
    'Dedicated FE entry point for lineage/progeny/ancestor rendering.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_lineage');

// Existing plugin registrations are kept for backward compatibility.
ExtensionUtility::registerPlugin(
    'genealogy',
    'Person',
    'Genealogical Table',
    'gy-person-icon',
    'plugins',
    'description Person Plugin tbd.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_person');

ExtensionUtility::registerPlugin(
    'genealogy',
    'Surnames',
    'Genealogical Surnames Table',
    'gy-surname-icon',
    'plugins',
    'description Surnames Plugin tbd.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_surnames');

ExtensionUtility::registerPlugin(
    'genealogy',
    'Location',
    'Genealogical Location Table',
    'gy-location-icon',
    'plugins',
    'description Location Plugin tbd.'
);
ExtensionManagementUtility::addPiFlexFormValue('*', $frontendContractFlexForm, 'genealogy_location');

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