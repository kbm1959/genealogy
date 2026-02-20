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
    'gy-givenname-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_givennames.gif',
    ],
    'gy-source-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_source.gif',
    ],
    'gy-namesuffix-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_namesuffixes.gif',
    ],
    'gy-surname-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_surnames.gif',
    ],
    'gy-givenname-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_givennames.gif',
    ],
    'gy-titlesuffix-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_titlesuffixes.gif',
    ],
    'gy-title-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_titles.gif',
    ],
    'gy-denomination-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_denomination.gif',
    ],
    'gy-profession-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_profession.gif',
    ],
    'gy-furtherrelation-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/tx_genealogy_domain_model_furtherrelation.gif',
    ],
    'genealogy-plugin-person' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:genealogy/Resources/Public/Icons/user_plugin_person.svg'
    ],
    'genealogy-female-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/female.gif',
    ],
    'genealogy-male-icon' => [
        'provider' => BitmapIconProvider::class,
        // The source bitmap file
        'source' => 'EXT:genealogy/Resources/Public/Icons/male.gif',
    ],
];
