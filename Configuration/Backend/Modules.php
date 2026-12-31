<?php

declare(strict_types=1);

use KBM\Genealogy\Controller\Backend\MaintenanceController;
use KBM\Genealogy\Controller\Backend\ReviewController;

/**
 * Backend module to check the changes proposed on the website, for administrators also to tidy up and save the family trees
 */
return [
    'genealogy_review' => [
        'parent' => 'web',
        'access' => 'user',
        'path' => '/module/web/genealogy-review',
        'iconIdentifier' => 'gy-review-module',
        'labels' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_mod_review.xlf',
        'inheritNavigationComponentFromMainModule' => false,
        'routes' => [
            '_default' => [
                'target' => ReviewController::class . '::listAction',
            ],
            'show' => [
                'path' => '/show',
                'target' => ReviewController::class . '::showAction',
            ],
            'decide' => [
                'path' => '/decide',
                'methods' => ['POST'],
                'target' => ReviewController::class . '::decideAction',
            ],
            'orphans' => [
                'path' => '/orphans',
                'target' => MaintenanceController::class . '::orphansAction',
            ],
            'orphans-delete' => [
                'path' => '/orphans/delete',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::deleteOrphansAction',
            ],
            'duplicates' => [
                'path' => '/duplicates',
                'target' => MaintenanceController::class . '::duplicatesAction',
            ],
            'duplicates-merge' => [
                'path' => '/duplicates/merge',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::mergeAction',
            ],
            'duplicates-mark' => [
                'path' => '/duplicates/mark',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::markAction',
            ],
            'deleted' => [
                'path' => '/deleted',
                'target' => MaintenanceController::class . '::deletedAction',
            ],
            'deleted-remove' => [
                'path' => '/deleted/remove',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::removeDeletedAction',
            ],
            'backup' => [
                'path' => '/backup',
                'target' => MaintenanceController::class . '::backupAction',
            ],
            'backup-create' => [
                'path' => '/backup/create',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::createBackupAction',
            ],
            'backup-download' => [
                'path' => '/backup/download',
                'target' => MaintenanceController::class . '::downloadBackupAction',
            ],
            'backup-delete' => [
                'path' => '/backup/delete',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::deleteBackupAction',
            ],
            'notifications' => [
                'path' => '/notifications',
                'target' => MaintenanceController::class . '::notificationsAction',
            ],
            'notifications-test' => [
                'path' => '/notifications/test',
                'methods' => ['POST'],
                'target' => MaintenanceController::class . '::testNotificationAction',
            ],
        ],
    ],
];
