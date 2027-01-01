<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Genealogical Table',
    'description' => 'Manage family trees and show them on a website: people with relatives, progeny and ancestors, events, photos and sources',
    'category' => 'plugin',
    'author' => 'Karl Benedikt Molter',
    'author_email' => 'kontakt@karl-molter.de',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'php' => '8.2.0-8.5.99',
            'typo3' => '13.4.0-14.3.99',
            'static_info_tables' => '13.4.0-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'scheduler' => '13.4.0-14.3.99',
        ],
    ],
];
