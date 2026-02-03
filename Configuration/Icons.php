<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\BitmapIconProvider;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
    'gy-person-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_person.gif',
    ],
    'gy-location-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_location.gif',
    ],
    'genealogy-plugin-person' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:genealogy/Resources/Public/Icons/user_plugin_person.svg'
    ],
];
