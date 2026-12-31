<?php

use KBM\Genealogy\Backend\Form\Element\ReloadIfNeededElement;
use KBM\Genealogy\UserFuncs\PersonSuggestReceiver;

return [
    'ctrl' => [
        'title' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage',
        'label' => 'uid',
        'hideTable' => true,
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
        'searchFields' => 'm_comment',
        'typeicon_classes' => [
            'default' => 'gy-marriage-icon',
        ],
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
                'foreign_table' => 'tx_genealogy_domain_model_marriage',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_marriage}.{#pid}=###CURRENT_PID### AND {#tx_genealogy_domain_model_marriage}.{#sys_language_uid} IN (-1,0)',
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
        'source_details' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_sourcedetail.list',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_sourcedetail.list.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_sourcedetail',
                'foreign_field' => 'marriage',
                'foreign_sortby' => 'sorting',
                'maxitems' => 100,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'levelLinksPosition' => 'bottom',
                ],
                'overrideChildTca' => [
                    'columns' => [
                        'fact' => ['config' => ['required' => true]],
                    ],
                ],
            ],
        ],
        'events' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.events',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.events.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_event',
                'foreign_field' => 'marriage',
                'foreign_sortby' => 'sorting',
                'maxitems' => 100,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'levelLinksPosition' => 'bottom',
                ],
            ],
        ],
        'married' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.married',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.married.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        0 => '',
                        1 => '',
                    ]
                ],
                'default' => 0,
            ]
        ],
        'marriage_type' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_type',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_type.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_type.I.0', ''],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_type.I.1', 'civil'],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_type.I.2', 'church'],
                ],
                'default' => '',
            ],
        ],
        'marriage_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_day.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'marriage_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_month.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'marriage_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_year.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'marriage_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_precision.description',
            'onChange' => 'reload',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                // Reload only if other fields are needed
                ReloadIfNeededElement::OPTION => [3, 7],
                'items' => [
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.0', 0],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.1', 1],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.2', 2],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.3', 3],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.4', 4],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.5', 5],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.6', 6],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.7', 7],
                ],
                'size' => 1,
                'maxitems' => 1,
                'eval' => ''
            ],
        ],
        'marriage_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_day_two.description',
            'displayCond' => 'FIELD:marriage_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'marriage_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_month_two.description',
            'displayCond' => 'FIELD:marriage_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'marriage_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_year_two.description',
            'displayCond' => 'FIELD:marriage_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_day.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_month.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_year.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_precision.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                // Reload only if other fields are needed
                ReloadIfNeededElement::OPTION => [3, 7],
                'items' => [
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.0', 0],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.1', 1],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.2', 2],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.3', 3],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.4', 4],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.5', 5],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.6', 6],
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.precision.I.7', 7],
                ],
                'size' => 1,
                'maxitems' => 1,
                'eval' => ''
            ],
        ],
        'divorce_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_day_two.description',
            'displayCond' => 'FIELD:divorce_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_month_two.description',
            'displayCond' => 'FIELD:divorce_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorce_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_year_two.description',
            'displayCond' => 'FIELD:divorce_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'divorced' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorced',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorced.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        0 => '',
                        1 => '',
                    ]
                ],
                'default' => 0,
            ]
        ],
        'sorting_self' => [
            'config' => [
                'type' => 'passthrough',
            ]
        ],
        'sorting_spouse' => [
            'config' => [
                'type' => 'passthrough',
            ]
        ],
        'm_comment' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.m_comment',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.m_comment.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'm_marriage_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.m_marriage_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.m_marriage_name.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_surnames',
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
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'f_marriage_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.f_marriage_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.f_marriage_name.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_surnames',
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
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'marriage_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_location.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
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
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'marriage_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.marriage_source.description',
            'displayCond' => 'FIELD:married:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'size' => 2,
                'maxitems' => 9999,
                'multiple' => false,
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
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'divorce_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_location.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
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
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'divorce_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.divorce_source.description',
            'displayCond' => 'FIELD:divorced:=:1',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'size' => 12,
                'autoSizeMax' => 30,
                'maxitems' => 9999,
                'multiple' => false,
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
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'self' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.self',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.self.description',
            'config' => [
                'type' => 'group',
                'renderType' => 'genealogyPartner',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'suggestOptions' => [
                    'tx_genealogy_domain_model_person' => [
                        'receiverClass' => PersonSuggestReceiver::class,
                        // PartnerElement sends the uid of the person whose partner is selected
                        'addWhere' => 'AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID###',
                        'partner' => true,
                    ],
                ],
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
                        'disabled' => true,
                    ],
                ],
            ],
        ],
        'spouse' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.spouse',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_marriage.spouse.description',
            'config' => [
                'type' => 'group',
                'renderType' => 'genealogyPartner',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'suggestOptions' => [
                    'tx_genealogy_domain_model_person' => [
                        'receiverClass' => PersonSuggestReceiver::class,
                        // PartnerElement sends the uid of the person whose partner is selected
                        'addWhere' => 'AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID###',
                        'partner' => true,
                    ],
                ],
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
                        'disabled' => true,
                    ],
                ],
            ],

        ],
    ],
    'palettes' => [
        'parnership' => [
            'showitem' => '
            self, spouse,
            --linebreak--,
            m_comment,'
            ],
        'marriage' => [
            'showitem' => '
            married, marriage_type,
            --linebreak--,
            marriage_day, marriage_month, marriage_year, 
            --linebreak--,
            marriage_precision,
            --linebreak--,
            marriage_day_two, marriage_month_two, marriage_year_two,
            --linebreak--,
            m_marriage_name, f_marriage_name, 
            --linebreak--,
            marriage_location, marriage_source,',
            ],
        'divorce' => [
            'showitem' => '
            divorced,
            --linebreak--,
            divorce_day, divorce_month, divorce_year,
            --linebreak--,
            divorce_precision,
            --linebreak--,
            divorce_day_two, divorce_month_two, divorce_year_two,
            --linebreak--,
            divorce_location, divorce_source,',
            ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:partners.tabs.partners,
            --palette--;;parnership,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:partners.tabs.marriage,
            --palette--;;marriage,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:partners.tabs.divorce,
            --palette--;;divorce,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:partners.tabs.events,
            events,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.sources,
            source_details,
            --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language, 
                sys_language_uid, 
                l10n_parent, 
                l10n_diffsource,
            --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, 
                hidden, 
                starttime, 
                endtime,',
            ],
    ],
];
