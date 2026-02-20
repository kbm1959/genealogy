<?php

declare(strict_types=1);

use KBM\Genealogy\Controller\LocationController;
use KBM\Genealogy\Controller\PersonController;
use KBM\Genealogy\Controller\SurnamesController;
use KBM\Genealogy\UserFuncs\PostProcessLabel;
use Psr\Log\LogLevel;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Log\Writer\FileWriter;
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

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = PostProcessLabel::class;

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
    $registerFrontendPlugin('TopicIndex', [SurnamesController::class => 'list']);
    $registerFrontendPlugin('PersonList', [PersonController::class => 'list']);
    $registerFrontendPlugin('FamilyDetail', [PersonController::class => 'show']);
    $registerFrontendPlugin('Lineage', [PersonController::class => 'list']);

    // Backward-compatible plugin registrations.
    $registerFrontendPlugin('Person', [PersonController::class => 'list, show']);
    $registerFrontendPlugin('Surnames', [SurnamesController::class => 'list']);
    $registerFrontendPlugin('Location', [LocationController::class => 'list']);
})();
