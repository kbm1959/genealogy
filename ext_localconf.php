<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use KBM\Genealogy\Controller\PersonController;
use KBM\Genealogy\Controller\LocationController;
use KBM\Genealogy\UserFuncs\PostProcessLabel;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

ExtensionManagementUtility::addUserTSConfig('
    TCEMAIN.table.tx_kbmgy_person.ctrl.defaultValues.label_name = [unknown]
    TCEMAIN.table.tx_kbmgy_location.ctrl.defaultValues.label_name = [unknown]
');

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
'Location',
[
    LocationController::class => 'list',
],
// non-cacheable actions
[
],        
ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,        
);
