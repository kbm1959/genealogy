<?php
return [
    'ctrl' => [
        'title' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source',
        'label' => 'source',
        'default_sortby' => 'source',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'cruser_id' => 'cruser_id',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'searchFields' => 'source,author,publication,archive,call_number,s_comment,source_link',
        'typeicon_classes' => [
            'default' => 'gy-source-icon',
        ],
    ],
    'types' => [
        '1' => ['showitem' => 'source, author, publication, --palette--;;archive, s_comment, source_link, --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language, sys_language_uid, l10n_parent, l10n_diffsource, --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, hidden, starttime, endtime'],
    ],
    'palettes' => [
        'archive' => ['showitem' => 'archive, call_number'],
    ],
    'columns' => [
        'sys_language_uid' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.language',
            'config' => [
                'type' => 'language',
            ],
        ],
        'l10n_parent' => [
            'displayCond' => 'FIELD:sys_language_uid:>:0',
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.l18n_parent',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'default' => 0,
                'items' => [
                    ['', 0],
                ],
                'foreign_table' => 'tx_genealogy_domain_model_source',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_source}.{#pid}=###CURRENT_PID### AND {#tx_genealogy_domain_model_source}.{#sys_language_uid} IN (-1,0)',
            ],
        ],
        'l10n_diffsource' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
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
                'behaviour' => [
                    'allowLanguageSynchronization' => true
                ]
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
                'behaviour' => [
                    'allowLanguageSynchronization' => true
                ]
            ],
        ],

        'source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.source.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'author' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.author',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.author.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'publication' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.publication',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.publication.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 2,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'archive' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.archive',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.archive.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'call_number' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.call_number',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.call_number.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        's_comment' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.s_comment',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.s_comment.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'source_link' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.source_link',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_source.source_link.description',
            'config' => [
                'type' => 'link',
                'allowedTypes' => ['page', 'url', 'file', 'mail', 'telephone'],
            ],
        ],
    
    ],
];
