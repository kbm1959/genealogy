<?php

declare(strict_types=1);

use KBM\Genealogy\Controller\Backend\ReviewController;

/**
 * Backend module to check the changes proposed on the website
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
        ],
    ],
];
