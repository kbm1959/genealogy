<?php

use KBM\Genealogy\Backend\Form\Element\ReloadIfNeededElement;

return [
    'ctrl' => [
        'title' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location',
        'label' => 'city',
        'default_sortby' => 'city',
        'label_alt' => 'zip, city, country, region',
        'label_userFunc' => \KBM\Genealogy\UserFuncs\LocationLabelsUserFunc::class . '->getLocationLabels',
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
        'searchFields' => 'city,label_name,lo_comment,longitude,latitude,location_link',
        'typeicon_classes' => [
            'default' => 'gy-location-icon',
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
                'foreign_table' => 'tx_genealogy_domain_model_location',
                'foreign_table_where' => 'AND {#tx_genealogy_domain_model_location}.{#pid}=###CURRENT_PID### AND {#tx_genealogy_domain_model_location}.{#sys_language_uid} IN (-1,0)',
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
        'label_name' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.label_name',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.label_name.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'city' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.city',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.city.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'zip' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.zip',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.zip.description',
            'config' => [
                'type' => 'input',
                'size' => 4,
                'eval' => 'int',
                'default' => 0
            ]
        ],
        'lo_comment' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.lo_comment',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.lo_comment.description',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 5,
                // Only the browser checks this, so longer texts of older records and imports are kept.
                'max' => 100,
                'eval' => 'trim',
                'default' => ''
            ],
        ],
        'lo_source' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.lo_source',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.lo_source.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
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
        'longitude' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.longitude',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.longitude.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
            ],
        ],
        'latitude' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.latitude',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.latitude.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
            ],
        ],
        'location_link' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.location_link',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.location_link.description',
            'config' => [
                'type' => 'link',
                'size' => 30,
                'allowedTypes' => ['url'],
            ],
        ],
        'country' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.country',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.country.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                // Reload only if other fields are needed
                ReloadIfNeededElement::OPTION => ReloadIfNeededElement::REGIONS,
                'foreign_table' => 'static_countries',
                'foreign_table_where' => "ORDER BY static_countries.cn_short_en",
                'items' => [
                    // The browser only treats an empty text as missing, not 0. Without this entry, it would select the first country
                    // for a place that has none.
                    ['', ''],
                ],
                'default' => 54,
                'required' => true,
                // No additional entry "INVALID VALUE" for a place without a country
                'disableNoMatchingValueElement' => true,
                'maxitems' => 1,
            ],

        ],
        'region' => [
            'exclude' => true,
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.region',
            'description' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:tx_genealogy_domain_model_location.region.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'static_country_zones',
                'foreign_table_where' => "AND static_country_zones.zn_country_iso_nr = (SELECT cn_iso_nr from static_countries WHERE static_countries.uid = ###REC_FIELD_country###) ORDER BY static_country_zones.zn_code",
                'items' => [
                    // With 0 instead of an empty text, TYPO3 would save the default value for a place without a region.
                    ['', ''],
                ],
                'default' => 89,
                // No additional entry "INVALID VALUE" for a place without a region
                'disableNoMatchingValueElement' => true,
                'minitems' => 0,
                'maxitems' => 1,
            ],
        ],
    
    ],
    'palettes' => [
        'addressRow1' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.palette.addressRow1',
            'showitem' => 'zip, city',
        ],
        'addressRow2' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.palette.addressRow2',
            'showitem' => 'country, region',
        ],
        'addressRow3' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.palette.addressRow3',
            'showitem' => 'lo_comment, --linebreak--, lo_source',
        ],
        'coordinates' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.palette.coordinates',
            'showitem' => 'longitude, latitude',
        ],
        'link' => [
            'label' => 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.palette.link',
            'showitem' => 'location_link',
        ],
],

    'types' => [
        '1' => [
            'showitem' => '
                --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.tabs.address,
                --palette--;;addressRow1,
                --palette--;;addressRow2,
                --palette--;;addressRow3,
                --div--;LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:location.tabs.references,
                --palette--;;coordinates,
                --palette--;;link,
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
