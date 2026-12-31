<?php

use KBM\Genealogy\Backend\Form\Element\ReloadIfNeededElement;
use KBM\Genealogy\Service\MediaListService;
use KBM\Genealogy\UserFuncs\PersonSuggestReceiver;
use TYPO3\CMS\Core\Resource\FileType;

// Media files have the same fields as everywhere in TYPO3 and a poster of their own.
$mediaTypes = array_map(
    static fn (string $palette): array => [
        'showitem' => '--palette--;;' . $palette . ', ' . MediaListService::POSTER_FIELD . ', --palette--;;filePalette',
    ],
    [
        FileType::UNKNOWN->value => 'basicoverlayPalette',
        FileType::TEXT->value => 'basicoverlayPalette',
        FileType::IMAGE->value => 'imageoverlayPalette',
        FileType::AUDIO->value => 'audioOverlayPalette',
        FileType::VIDEO->value => 'videoOverlayPalette',
        FileType::APPLICATION->value => 'basicoverlayPalette',
    ]
);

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
            'label_name',
        'typeicon_column' => 'gender',
        'typeicon_classes' => [
            'default' => 'gy-person-icon',
            'm' => 'gy-person-male-icon',
            'f' => 'gy-person-female-icon',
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
        // Makes the modification date available as Person::$tstamp.
        'tstamp' => [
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
        'birth_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_location.description',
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
        'birth_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_source.description',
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
        'death_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_location.description',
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
        'death_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.death_source.description',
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
        'deceased' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.deceased',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.deceased.description',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'default' => 0,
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
        'burial_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_location.description',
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
        'burial_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.burial_source.description',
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
        'baptism_location' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_location',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.baptism_location.description',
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
        'denomination' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.denomination',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.denomination.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_denomination',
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
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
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
        'address_zip' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_zip',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_zip.description',
            'config' => [
                'type' => 'input',
                'size' => 10,
                'max' => 20,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'address_latitude' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_latitude',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_latitude.description',
            'config' => [
                'type' => 'input',
                'size' => 12,
                'max' => 20,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'address_longitude' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_longitude',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_longitude.description',
            'config' => [
                'type' => 'input',
                'size' => 12,
                'max' => 20,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        // No column of the table, see AddressElement and AddressHook
        'address_options' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.address_options',
            'config' => [
                'type' => 'user',
                'renderType' => 'genealogyAddress',
            ],
        ],
        'city' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.city',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.city.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_location',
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
                    ],
                    'listModule' => [
                        'disabled' => true,
                    ],
                ],
            ],
            
        ],
        'phone' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.phone',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.phone.description',
            'config' => [
                'type' => 'input',
                'size' => 20,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'mobile' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mobile',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.mobile.description',
            'config' => [
                'type' => 'input',
                'size' => 20,
                'eval' => 'trim',
                'default' => ''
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
        'call_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.call_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.call_name.description',
            'config' => [
                'type' => 'input',
                'renderType' => 'genealogyCallName',
                'max' => 100,
                'eval' => 'trim',
                'default' => ''
            ]
        ],
        'nickname' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.nickname',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.nickname.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 100,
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
                        'createNewRelationLinkTitle' => 'LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:asset_references.addFileReference'
                    ],
                    'maxitems' => 10,
                    'allowed' => 'common-media-types',
                    'overrideChildTca' => [
                        'types' => $mediaTypes,
                    ],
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
                    'maxitems' => 25,
                    'allowed' => 'common-image-types',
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
        'birth_name_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name_source.description',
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
        'birth_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.birth_name.description',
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
        'first_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.first_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.first_name.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_givennames',
                'MM' => 'tx_genealogy_person_givennames_mm',
                'size' => 2,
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
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'suggestOptions' => [
                    'tx_genealogy_domain_model_person' => [
                        'receiverClass' => PersonSuggestReceiver::class,
                        'addWhere' => 'AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID###',
                        'gender' => 'f',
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
        'father' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.father',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.father.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 1,
                'maxitems' => 1,
                'suggestOptions' => [
                    'tx_genealogy_domain_model_person' => [
                        'receiverClass' => PersonSuggestReceiver::class,
                        'addWhere' => 'AND {#tx_genealogy_domain_model_person}.uid <> ###THIS_UID###',
                        'gender' => 'm',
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
        'profession' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.profession',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.profession.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_profession',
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
        'title' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.title.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_titles',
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
                'MM' => 'tx_genealogy_person_namesuffixes_mm',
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
                    'collapseAll' => false,
                    'expandSingle' => true,
                    'levelLinksPosition' => 'bottom',
                ],
            ],

        ],
        'source_details' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_sourcedetail.list',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_sourcedetail.list.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_sourcedetail',
                'foreign_field' => 'person',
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
        'further_names' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.further_names',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.further_names.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_furthername',
                'foreign_field' => 'person',
                'foreign_sortby' => 'sorting',
                'maxitems' => 50,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'levelLinksPosition' => 'bottom',
                ],
            ],
        ],
        'events' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_person.events',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_genealogy_domain_model_event',
                'foreign_field' => 'person',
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
                    'collapseAll' => false,
                    'expandSingle' => true,
                    'levelLinksPosition' => 'bottom',
                ],
            ],

        ],
    
    ],
    'palettes' => [
        'person' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.person.description',
            'showitem' => 
                'first_name, birth_name, 
                --linebreak--, call_name, birth_name_source,
                --linebreak--, nickname, gender,
                --linebreak--, title, name_suffix,
                --linebreak--, further_names',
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
                'deceased,
                --linebreak--,
                death_day, death_month, death_year, 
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
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.address.note',
            'showitem' => '
            address_in_use,
            --linebreak--, 
            address, address_zip, city,
            --linebreak--,
            address_latitude, address_longitude,
            --linebreak--,
            address_options,
            --linebreak--,
            phone, mobile, 
            --linebreak--, 
            email',
        ],
        'details' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.details.description',
            'showitem' => '
            profession,
            --linebreak--,
            education, source_general,
            --linebreak--,
            comment,',
        ],
        'images' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.images.description',
            'showitem' => 'image',
        ],
        'media' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.media.description',
            'showitem' => 'media',
        ],
        'partners' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.partners.description',
            'showitem' => 'partners,',
        ],
        'events' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.events.description',
            'showitem' => 'events',
        ],
    ],
    'types' => [
      0 => [
        'showitem' => '
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.person,
              --palette--;;person,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.details,
              --palette--;;details,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.address,
              --palette--;;address,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.birth,
              --palette--;;birth_1,
              --palette--;;birth_2,
              --palette--;;baptism_1,
              --palette--;;baptism_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.parents,
              --palette--;;parents,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.partners,
              --palette--;;partners,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.events,
              --palette--;;events,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.death,
              --palette--;;death_1,
              --palette--;;death_2,
              --palette--;;burial_1,
              --palette--;;burial_2,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.sources,
              source_details,
            --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:person.tabs.media,
              --palette--;;images,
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
