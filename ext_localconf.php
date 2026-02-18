<?php

declare(strict_types=1);

use KBM\Genealogy\Controller\PersonController;
use KBM\Genealogy\Controller\LocationController;
use KBM\Genealogy\Controller\SurnamesController;

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use KBM\Genealogy\UserFuncs\PostProcessLabel;
use Psr\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\FileWriter;
use TYPO3\CMS\Core\Core\Environment;

defined('TYPO3') || die();

//ExtensionManagementUtility::addStaticFile('genealogy', 'Configuration/TypoScript', 'Genealogy');

$GLOBALS['TYPO3_CONF_VARS']['LOG']['KBM']['Genealogy']['writerConfiguration'] = [
    // include INFO and all higher levels (notice, warning, error, critical, alert, emergency)
    LogLevel::INFO => [
        FileWriter::class => [
            // path is relative to the public web root; adjust if needed
            'logFile' => Environment::getVarPath() . '/log/typo3-info-notice.log',
        ],
    ],
];

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = PostProcessLabel::class;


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
'Surnames',
[
    SurnamesController::class => 'list',
],
// non-cacheable actions
[],        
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
