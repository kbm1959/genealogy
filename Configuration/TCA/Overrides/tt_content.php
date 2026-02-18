<?php

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die();

ExtensionUtility::registerPlugin(
    'genealogy',
    'Person',
    'Genealogical Table',
    'gy-person-icon',
    'plugins',
    'description Person Plugin tbd.'
);

ExtensionUtility::registerPlugin(
    'genealogy',
    'Surnames',
    'Genealogical Surnames Table',
    'gy-surname-icon',
    'plugins',
    'description Surnames Plugin tbd.'
);

ExtensionUtility::registerPlugin(
    'genealogy',
    'Location',
    'Genealogical Location Table',
    'gy-location-icon',
    'plugins',
    'description Location Plugin tbd.'
);

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    'pages',
    'genealogy_person,genealogy_surnames,genealogy_location',
    'after:subheader'
);