<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Genealogical Table',
    'description' => 'A typo3 frontend extension to display a pedigree table',
    'category' => 'plugin',
    'author' => 'Karl Molter',
    'author_email' => 'kontakt@karl-molter.de',
    'state' => 'experimental',
    'clearCacheOnLoad' => 0,
    'version' => '0.0.1',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'scheduler' => '13.4.0-14.3.99',
        ],
    ],
];
