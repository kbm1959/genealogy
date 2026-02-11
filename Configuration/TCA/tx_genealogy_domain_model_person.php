<?php

use KBM\Genealogy\UserFuncs\MotherFilter;
use KBM\Genealogy\UserFuncs\LabelsUserFunc;

return [
    'ctrl' => [
        'title' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person',
        'label' => 'label_name',
        //'label_alt' => 'first_name, birth_name, birth_year, birth_month, birth_day',
        //'label_userFunc' => LabelsUserFunc::class . '->getPersonLabels',
        'default_sortby' => 'ORDER BY label_name ASC',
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
        'searchFields' => 
            'comment,
            address,
            phone,
            mobile,
            death_reason,
            education,
            source_general,
            email,
            birth_name,',
        'typeicon_classes' => [
            'default' => 'gy-person-icon',
        ],
    ],
    'types' => [
        1 => [
            'showitem' => 
                'birth_day, 
                birth_month, 
                birth_year, 
                birth_precision, 
                death_day, 
                death_month, 
                death_year, 
                death_precision, 
                burial_day, 
                burial_month, 
                burial_year, 
                burial_precision, 
                baptism_day, 
                baptism_month, 
                baptism_year, 
                baptism_precision, 
                comment, 
                address, 
                phone, 
                mobile, 
                address_in_use, 
                gender, 
                death_reason, 
                education, 
                source_general, 
                media, 
                media_poster, 
                image, 
                email, 
                birth_name, 
                first_name, 
                father, 
                mother, 
                birth_location, 
                birth_source, 
                profession, 
                death_location, 
                death_source, 
                burial_location, 
                burial_source, 
                baptism_location, 
                baptism_source, 
                city, 
                life_location, 
                denomination, 
                title, 
                name_suffix, 
                title_suffix, 
                relation, 
                partners, 
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language, 
                sys_language_uid, 
                l10n_parent, 
                l10n_diffsource, 
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, 
                hidden, 
                starttime, 
                endtime,'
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
                'foreign_table' => 'tx_genealogy_domain_model_person',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_person}.{#pid}=###CURRENT_PID### AND {#tx_genealogy_domain_model_person}.{#sys_language_uid} IN (-1,0)',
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
                ],
            ],
        ],
        'label_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.label_name',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
            ],
        ],
        'birth_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_day',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'trim,int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ],
        ],
        'birth_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_day_two.description',
            'displayCond' => 'FIELD:birth_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'trim,int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ],
        ],
        'birth_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_month',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'birth_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_month_two.description',
            'displayCond' => 'FIELD:birth_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'birth_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_year',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],  
            ]
        ],
        'birth_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_year_two.description',
            'displayCond' => 'FIELD:birth_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ],
        ],
        'birth_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_precision.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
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
        'death_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_day',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'death_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_day_two.description',
            'displayCond' => 'FIELD:death_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'death_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_month',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'death_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_month_two.description',
            'displayCond' => 'FIELD:death_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'death_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_year',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'death_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_year_two.description',
            'displayCond' => 'FIELD:death_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'death_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_precision.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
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
        'burial_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_day',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'burial_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_day_two.description',
            'displayCond' => 'FIELD:burial_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'burial_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_month',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'burial_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_month_two.description',
            'displayCond' => 'FIELD:burial_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'burial_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_year',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'burial_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_year_two.description',
            'displayCond' => 'FIELD:burial_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'burial_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_precision.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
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
        'baptism_day' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_day',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'baptism_day_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_day',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_day_two.description',
            'displayCond' => 'FIELD:baptism_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 31,
                ],
            ]
        ],
        'baptism_month' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_month',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'baptism_month_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_month',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_month_two.description',
            'displayCond' => 'FIELD:baptism_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 2,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 12,
                ],
            ]
        ],
        'baptism_year' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_year',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'baptism_year_two' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_year',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_year_two.description',
            'displayCond' => 'FIELD:baptism_precision:IN:3,7',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0,
                'range' => [
                    'lower' => 0,
                    'upper' => 9999,
                ],
            ]
        ],
        'baptism_precision' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_precision',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_precision.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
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
        'comment' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.comment',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.comment.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'address' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 1,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'phone' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.phone',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.phone.description',
            'config' => [
                'type' => 'link',
                'allowedTypes' => 'telephone',
            ]
        ],
        'mobile' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mobile',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mobile.description',
            'config' => [
                'type' => 'link',
                'allowedTypes' => 'telephone',
            ]
        ],
        'address_in_use' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_in_use',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_in_use.description',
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
        'gender' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender.description',
            'config' => [
                'type' => 'radio',
                'items' => [
                    [
                      'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender.I.0',
                      'f'
                    ],
                    [
                      'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender.I.1',
                      'm',
                    ],
                    [
                      'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender.I.2',
                      'd',
                    ],
                    [
                      'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.gender.I.3',
                      'u',
                    ],
                ],
            ],
        ],
        'death_reason' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_reason',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_reason.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'education' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.education',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.education.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'source_general' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.source_general',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.source_general.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'media' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.media',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.media.description',
            'config' => [
                    'type' => 'file',
                    'appearance' => [
                        'createNewRelationLinkTitle' => 'LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:images.addFileReference'
                    ],
                    'overrideChildTca' => [
                        'types' => [
                            '0' => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_TEXT => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_IMAGE => [
                                'showitem' => '
                                --palette--;;imageoverlayPalette,
                                --palette--;;filePalette',
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_AUDIO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_VIDEO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_APPLICATION => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ]
                        ],
                    ],
                    'foreign_match_fields' => [
                        'fieldname' => 'media',
                        'tablenames' => 'tx_genealogy_domain_model_person',
                       # 'table_local' => 'sys_file',
                    ],
                    'maxitems' => 1,
                    'allowed' => 'common-media-types'
                ],
            
        ],
        'media_poster' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.media_poster',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.media_poster.description',
            'config' => [
                    'type' => 'file',
                    'appearance' => [
                        'createNewRelationLinkTitle' => 'LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:images.addFileReference'
                    ],
                    'overrideChildTca' => [
                        'types' => [
                            '0' => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_TEXT => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_IMAGE => [
                                'showitem' => '
                                --palette--;;imageoverlayPalette,
                                --palette--;;filePalette',
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_AUDIO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_VIDEO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_APPLICATION => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ]
                        ],
                    ],
                    'foreign_match_fields' => [
                        'fieldname' => 'media_poster',
                        'tablenames' => 'tx_genealogy_domain_model_person',
                       # 'table_local' => 'sys_file',
                    ],
                    'maxitems' => 1,
                    'allowed' => 'common-image-types'
                ],
            
        ],
        'image' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.image',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.image.description',
            'config' => [
                    'type' => 'file',
                    'appearance' => [
                        'createNewRelationLinkTitle' => 'LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:images.addFileReference'
                    ],
                    'overrideChildTca' => [
                        'types' => [
                            '0' => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_TEXT => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_IMAGE => [
                                'showitem' => '
                                --palette--;;imageoverlayPalette,
                                --palette--;;filePalette',
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_AUDIO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_VIDEO => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ],
                            \TYPO3\CMS\Core\Resource\File::FILETYPE_APPLICATION => [
                                'showitem' => '
                                --palette--;LLL:EXT:lang/locallang_tca.xlf:sys_file_reference.imageoverlayPalette;imageoverlayPalette,
                                --palette--;;filePalette'
                            ]
                        ],
                    ],
                    'foreign_match_fields' => [
                        'fieldname' => 'image',
                        'tablenames' => 'tx_genealogy_domain_model_person',
                        #'table_local' => 'sys_file',
                    ],
                    'maxitems' => 15,
                    'allowed' => 'common-media-types',
                ],
            
        ],
        'email' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.email',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.email.description',
            'config' => [
                'type' => 'email',
                'size' => 25,
            ]
        ],
        'birth_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_surnames',
                'foreign_table' => 'tx_genealogy_domain_model_surnames',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_surnames}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_surnames.sn_name',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'first_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.first_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.first_name.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_givennames',
                'foreign_table' => 'tx_genealogy_domain_model_givennames',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_givennames}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_givennames.gn_name',
                'MM' => 'tx_genealogy_person_givennames_mm',
                'size' => 3,
                'autoSizeMax' => 5,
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
                        'windowOpenParameters' => 'height=500,width=500,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'father' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.father',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.father.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'tx_genealogy_domain_model_person',
                'foreign_table_where' => '
                    AND {#tx_genealogy_domain_model_person}.pid = ###CURRENT_PID### 
                    AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID### 
                    AND {#tx_genealogy_domain_model_person}.gender = "m" 
                    AND {#tx_genealogy_domain_model_person}.birth_year < (###REC_FIELD_birth_year### -10) 
                    AND {#tx_genealogy_domain_model_person}.birth_year > (###REC_FIELD_birth_year### -80)
                    ORDER BY tx_genealogy_domain_model_person.label_name ASC',
                'size' => 1,
                'maxitems' => 1,
                'items' => [
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang.xlf:tx_genealogy_domain_model_unknown', 0],
                ],
                'fieldControl' => [
                    'editPopup' => [
                        'disabled' => false,
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###CURRENT_PID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => false,
                    ],
                ],
            ],
            
        ],
        'mother' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mother',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mother.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'tx_genealogy_domain_model_person',
                'foreign_table_where' => '
                    AND {#tx_genealogy_domain_model_person}.pid = ###CURRENT_PID### 
                    AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID### 
                    AND {#tx_genealogy_domain_model_person}.gender = "f" 
                    AND {#tx_genealogy_domain_model_person}.birth_year < (###REC_FIELD_birth_year### -10) 
                    AND {#tx_genealogy_domain_model_person}.birth_year > (###REC_FIELD_birth_year### -85)
                    ORDER BY tx_genealogy_domain_model_person.label_name ASC',
                'size' => 1,
                'maxitems' => 1,
                'items' => [
                    ['LLL:EXT:genealogy/Resources/Private/Language/locallang.xlf:tx_genealogy_domain_model_unknown', 0],
                ],
                'fieldControl' => [
                    'editPopup' => [
                        'disabled' => false,
                        'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###CURRENT_PID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => false,
                    ],
                ],
            ],
        
        ],
        'birth_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_location.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'birth_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_source.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'foreign_table' => 'tx_genealogy_domain_model_source',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_source}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_source.source',
                'MM' => 'tx_genealogy_person_source_mm',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'profession' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.profession',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.profession.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_profession',
                'foreign_table' => 'tx_genealogy_domain_model_profession',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_profession}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_profession.profession',
                'MM' => 'tx_genealogy_person_profession_mm',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'death_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_location.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'death_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_source.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'foreign_table' => 'tx_genealogy_domain_model_source',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_source}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_source.source',
                'MM' => 'tx_genealogy_person_deathsource_source_mm',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'burial_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_location.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'burial_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_source.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'foreign_table' => 'tx_genealogy_domain_model_source',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_source}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_source.source',
                'MM' => 'tx_genealogy_person_burialsource_source_mm',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'baptism_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_location.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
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
        'baptism_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_source.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'foreign_table' => 'tx_genealogy_domain_model_source',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_source}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_source.source',
                'MM' => 'tx_genealogy_person_baptismsource_source_mm',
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'city' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.city',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.city.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
                'size' => 1,
                'maxitems' => 1,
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'life_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.life_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.life_location.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_location.city',
                'size' => 2,
                'maxitems' => 9999,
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
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'denomination' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.denomination',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.denomination.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_denomination',
                'foreign_table' => 'tx_genealogy_domain_model_denomination',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_denomination}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_denomination.den_name',
                'default' => 0,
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
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'title' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title.description',
            'config' => [
                'type' => 'group',
                'foreign_table' => 'tx_genealogy_domain_model_titles',
                'allowed' => 'tx_genealogy_domain_model_titles',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_titles}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_titles.title_long',
                'MM' => 'tx_genealogy_person_titles_mm',
                'size' => 2,
                'maxitems' => 9999,
                'multiple' => true,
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
                        'options' => [
                            'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                        ],
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'name_suffix' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.name_suffix',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.name_suffix.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_namesuffixes',
                'foreign_table' => 'tx_genealogy_domain_model_namesuffixes',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_namesuffixes}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_namesuffixes.name_suffix_long',
                'MM' => 'tx_genealogy_person_namesuffixes_mm',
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
                        'options' => [
                            'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                        ],
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'title_suffix' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title_suffix',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title_suffix.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_titlesuffixes',
                'foreign_table' => 'tx_genealogy_domain_model_titlesuffixes',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_titlesuffixes}.pid = ###PAGE_TSCONFIG_ID### ORDER BY tx_genealogy_domain_model_titlesuffixes.title_suffix_long',
                'MM' => 'tx_genealogy_person_titlesuffixes_mm',
                'size' => 2,
                'autoSizeMax' => 3,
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
                        'options' => [
                            'windowOpenParameters' => 'height=500,width=800,status=0,menubar=0,scrollbars=1',
                        ],
                    ],
                    'addRecord' => [
                        'disabled' => false,
                        'options' => [
                            'pid' => '###PAGE_TSCONFIG_ID###',
                        ],
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'relation' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.relation',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.relation.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_furtherrelation',
                'foreign_field' => 'rself',
                'foreign_sortby' => 'sorting_rself',
                'foreign_label' => 'relation',
                'symmetric_field' => 'relation',
                'symmetric_sortby' => 'sorting_relation',
                'symmetric_label' => 'rself',
                'maxitems' => 10,
                'appearance' => [
                    'collapseAll' => 0,
                    'levelLinksPosition' => 'top',
                    'showSynchronizationLink' => 1,
                    'showPossibleLocalizationRecords' => 1,
                    'showAllLocalizationLink' => 1
                ],
            ],

        ],
        'partners' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.partners',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.partners.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_marriage',
                'foreign_field' => 'self',
                'foreign_sortby' => 'sorting_self',
                'foreign_label' => 'spouse',
                'symmetric_field' => 'spouse',
                'symmetric_sortby' => 'sorting_spouse',
                'symmetric_label' => 'self',
                'maxitems' => 15,
                'appearance' => [
                    'collapseAll' => 0,
                    'levelLinksPosition' => 'top',
                    'showSynchronizationLink' => 1,
                    'showPossibleLocalizationRecords' => 1,
                    'showAllLocalizationLink' => 1
                ],
            ],

        ],
    
    ],
    'palettes' => [
        'person' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.person.description',
            'showitem' => 
                'first_name, birth_name, 
                --linebreak--, gender, title,
                --linebreak--, title_suffix, name_suffix',
        ],
        'parents' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.parents.description',
            'showitem' => '
                mother, father, 
                --linebreak--, 
                relation,',
        ],
        'birth_1' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.birth.description',
            'showitem' => 
                'birth_day, birth_month, birth_year,
                --linebreak--,
                birth_precision,
                --linebreak--,
                birth_day_two, birth_month_two, birth_year_two,',
        ],
        'birth_2' => [
            'showitem' => 
                'birth_location, birth_source,',
        ],
        'baptism_1' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.baptism.description',
            'showitem' => 
                'baptism_day, baptism_month, baptism_year, 
                --linebreak--, 
                baptism_precision,
                --linebreak--,
                baptism_day_two, baptism_month_two, baptism_year_two,',
        ],
        'baptism_2' => [
            'showitem' => 
                'denomination,
                --linebreak--,
                baptism_location, baptism_source,', 
        ],
        'death_1' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.death.description',
            'showitem' => 
                'death_day, death_month, death_year, 
                --linebreak--, 
                death_precision,
                --linebreak--,
                death_day_two, death_month_two, death_year_two,',
        ],
        'death_2' => [
            'showitem' => 
                'death_location, death_source, 
                --linebreak--, death_reason',
        ],
        'burial_1' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.burial.description',
            'showitem' => 
                'burial_day, burial_month, burial_year, 
                --linebreak--, 
                burial_precision,
                --linebreak--,
                burial_day_two, burial_month_two, burial_year_two,',
        ],
        'burial_2' => [
            'showitem' => 
                'burial_location, burial_source, 
                --linebreak--, burial_reason',
        ],
        'address' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.address.description',
            'showitem' => '
            address, city, 
            --linebreak--,
            address_in_use,
            --linebreak--, 
            phone, mobile, 
            --linebreak--, 
            email',
        ],
        'details' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.details.description',
            'showitem' => '
            profession, education,
            --linebreak--,
            life_location, source_general,
            --linebreak--,
            comment,',
        ],
        'images' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.images.description',
            'showitem' => 'image',
        ],
        'media' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.media.description',
            'showitem' => '
            media,
            --linebreak--, 
            media_poster',
        ],
        'partners' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.partners.description',
            'showitem' => 'partners,',
        ],
    ],
    'types' => [
      0 => [
        'showitem' => '
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.person,
              --palette--;;person,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.details,
              --palette--;;details,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.birth,
              --palette--;;birth_1,
              --palette--;;birth_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.baptism,
              --palette--;;baptism_1,
              --palette--;;baptism_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.death,
              --palette--;;death_1,
              --palette--;;death_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.burial,
              --palette--;;burial_1,
              --palette--;;burial_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.address,
              --palette--;;address,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.parents,
              --palette--;;parents,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.partners,
              --palette--;;partners,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.images,
              --palette--;;images,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.media,
              --palette--;;media,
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
