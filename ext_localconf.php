<?php

declare(strict_types=1);

use KBM\Genealogy\Backend\AddressHook;
use KBM\Genealogy\Backend\CallNameHook;
use KBM\Genealogy\Backend\Form\DataFolderFormDataProvider;
use KBM\Genealogy\Backend\Form\Element\AddressElement;
use KBM\Genealogy\Backend\Form\Element\CallNameElement;
use KBM\Genealogy\Backend\Form\Element\PartnerElement;
use KBM\Genealogy\Backend\Form\Element\ReloadIfNeededResolver;
use KBM\Genealogy\Backend\Form\PhotoTitleFormDataProvider;
use KBM\Genealogy\Backend\Form\SourceDetailFormDataProvider;
use KBM\Genealogy\Backend\PhotoTextsHook;
use KBM\Genealogy\Backend\RegionHook;
use KBM\Genealogy\Backend\SourceDetailsHook;
use KBM\Genealogy\Controller\ChangeRequestController;
use KBM\Genealogy\Controller\PersonController;
use KBM\Genealogy\Controller\ReferenceController;
use KBM\Genealogy\Controller\ListTopicsController;
use KBM\Genealogy\Resource\PhotoDateExtractor;
use KBM\Genealogy\UserFuncs\PostProcessLabel;
use Psr\Log\LogLevel;
use TYPO3\CMS\Backend\Form\FormDataProvider\DatabaseRowDefaultValues;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaGroup;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaInputPlaceholders;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaRecordTitle;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaSelectItems;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Log\Writer\FileWriter;
use TYPO3\CMS\Core\Resource\Index\ExtractorRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die();

$GLOBALS['TYPO3_CONF_VARS']['LOG']['KBM']['Genealogy']['writerConfiguration'] = [
    // include INFO and all higher levels (notice, warning, error, critical, alert, emergency)
    LogLevel::INFO => [
        FileWriter::class => [
            // path is relative to the public web root; adjust if needed
            'logFile' => Environment::getVarPath() . '/log/typo3-info-notice.log',
        ],
    ],
];

// Register a hook to post-process labels after TCA processing.
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = PostProcessLabel::class;

// Alternative text of photos, texts entered in the form of a person
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = PhotoTextsHook::class;

// Coordinates of addresses, old address as event
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = AddressHook::class;

// Call name that is not one of the given names any more
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = CallNameHook::class;

// Region that is not part of the country of a place
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = RegionHook::class;

// Lists of sources and source details
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = SourceDetailsHook::class;
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass'][] = SourceDetailsHook::class;

// Date of photos uploaded in the backend
GeneralUtility::makeInstance(ExtractorRegistry::class)->registerExtractionService(PhotoDateExtractor::class);

// Emails about birthdays and wedding days
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1798760000] = 'EXT:genealogy/Resources/Private/Templates/Email/';

// Folder for new records in the forms of the backend, see DataFolderTsConfigListener
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][DataFolderFormDataProvider::class] = [
    'depends' => [TcaGroup::class],
];

// Mandatory title of photos in the form of a person
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][PhotoTitleFormDataProvider::class] = [
    'depends' => [TcaInputPlaceholders::class],
];

// Source details: one field for the fact and the source
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][SourceDetailFormDataProvider::class] = [
    'depends' => [DatabaseRowDefaultValues::class],
    'before' => [TcaSelectItems::class, TcaRecordTitle::class],
];

// Field for the partner in a marriage record
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1798329600] = [
    'nodeName' => 'genealogyPartner',
    'priority' => 40,
    'class' => PartnerElement::class,
];

// Buttons and check box for the address of a person
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1798588800] = [
    'nodeName' => 'genealogyAddress',
    'priority' => 40,
    'class' => AddressElement::class,
];

// Select box with the given names of a person
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1798675200] = [
    'nodeName' => 'genealogyCallName',
    'priority' => 40,
    'class' => CallNameElement::class,
];

// Select boxes that only reload the form if other fields are needed
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeResolver'][1798650000] = [
    'nodeName' => 'selectSingle',
    'priority' => 40,
    'class' => ReloadIfNeededResolver::class,
];

(static function (): void {
    /**
     * Registers a dedicated frontend plugin entry point.
     *
     * @param non-empty-string $pluginName Extbase plugin name.
     * @param array<class-string, string> $cacheableControllerActions Controller/action map.
     * @param array<class-string, string> $nonCacheableControllerActions Non-cacheable controller/action map.
     */
    $registerFrontendPlugin = static function (
        string $pluginName,
        array $cacheableControllerActions,
        array $nonCacheableControllerActions = []
    ): void {
        ExtensionUtility::configurePlugin(
            'genealogy',
            $pluginName,
            $cacheableControllerActions,
            $nonCacheableControllerActions,
            ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
        );
    };

    // Milestone 1A: dedicated frontend entry points.
    $registerFrontendPlugin(
        'TopicIndex',
        [
            ListTopicsController::class => 'list',
            PersonController::class => 'list,show,progeny,ancestors',
            ReferenceController::class => 'show',
            ChangeRequestController::class => 'list,edit,submit,new,create,withdraw',
        ],
        [
            ListTopicsController::class => 'list',
            PersonController::class => 'list',
            ChangeRequestController::class => 'list,edit,submit,new,create,withdraw',
        ]
    );

})();
