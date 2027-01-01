<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgSpriteIconProvider;
use TYPO3\CMS\Core\Information\Typo3Version;

/*
 * The files are used like the sprites of TYPO3. So the icons have the text color and the accent color of the backend,
 * in light and dark mode.
 */
$buildIcon = static fn (string $name): array => [
    'provider' => SvgSpriteIconProvider::class,
    'sprite' => 'EXT:genealogy/Resources/Public/Icons/Backend/' . $name . '.svg#icon',
];

return [
    // Records
    'gy-person-icon' => $buildIcon('person'),
    'gy-person-male-icon' => $buildIcon('person-male'),
    'gy-person-female-icon' => $buildIcon('person-female'),
    'gy-marriage-icon' => $buildIcon('marriage'),
    'gy-furtherrelation-icon' => $buildIcon('further-relation'),
    'gy-event-icon' => $buildIcon('event'),
    'gy-givenname-icon' => $buildIcon('given-name'),
    'gy-surname-icon' => $buildIcon('surname'),
    'gy-title-icon' => $buildIcon('title'),
    'gy-namesuffix-icon' => $buildIcon('name-suffix'),
    'gy-furthername-icon' => $buildIcon('further-name'),
    'gy-location-icon' => $buildIcon('location'),
    'gy-profession-icon' => $buildIcon('profession'),
    'gy-denomination-icon' => $buildIcon('denomination'),
    'gy-source-icon' => $buildIcon('source'),
    'gy-sourcedetail-icon' => $buildIcon('source-detail'),
    'gy-notification-icon' => $buildIcon('notification'),

    // Folders of a family tree
    'gy-folder-tree-icon' => $buildIcon('folder-tree'),
    'gy-folder-data-icon' => $buildIcon('folder-data'),

    'gy-plugin-icon' => $buildIcon('plugin'),

    // The modules of TYPO3 13 have colored tiles, those of TYPO3 14 have lines.
    'gy-review-module' => (new Typo3Version())->getMajorVersion() < 14 ? [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:genealogy/Resources/Public/Icons/Backend/module-review-tile.svg',
    ] : $buildIcon('module-review'),
];
