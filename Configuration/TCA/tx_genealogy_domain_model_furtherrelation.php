<?php
return [
    'ctrl' => [
        'title' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation',
        'label' => 'sorting_rself',
        'hideTable' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'cruser_id' => 'cruser_id',
        'versioningWS' => true,
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'searchFields' => '',
        'typeicon_classes' => [
            'default' => 'gy-furtherrelation-icon',
        ],
    ],
    'types' => [
        '1' => ['showitem' => '
        rself, relation, r_comment,
        --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, hidden, starttime, endtime'],
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.visible',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        0 => '',
                        1 => '',
                        'invertStateDisplay' => true
                    ]
                ],
            ],
        ],
        'starttime' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.starttime',
            'config' => [
                'type' => 'input',
                'renderType' => 'inputDateTime',
                'eval' => 'datetime,int',
                'default' => 0,
            ],
        ],
        'endtime' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.endtime',
            'config' => [
                'type' => 'input',
                'renderType' => 'inputDateTime',
                'eval' => 'datetime,int',
                'default' => 0,
                'range' => [
                    'upper' => mktime(0, 0, 0, 1, 1, 2038)
                ],
            ],
        ],
        'rself' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.rself',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.rself.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'fieldWizard' => [
                    'tableList' => [
                        'disabled' => true,
                    ],
                    'recordsOverview' => [
                        'disabled' => true,
                    ],
                ],
                'fieldControl' => [
                    'editPopup' => [
                        'disabled' => false,
                        'windowOpenParameters' => 'height=700,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => false,
                    ],
                ],
            ],
            
        ],
        'relation' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.relation',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.relation.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'fieldWizard' => [
                    'tableList' => [
                        'disabled' => true,
                    ],
                    'recordsOverview' => [
                        'disabled' => true,
                    ],
                ],

                'fieldControl' => [
                    'editPopup' => [
                        'disabled' => false,
                        'windowOpenParameters' => 'height=700,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => false,
                    ],
                ],
            ],
            
        ],
        'r_comment' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.r_comment',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_furtherrelation.r_comment.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
            ],
        ],
        'sorting_rself' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'sorting_relation' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
