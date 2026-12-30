<?php

declare(strict_types=1);

use KBM\Genealogy\UserFuncs\NameTypeUserFunc;

$labels = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:';
$labelPrefix = $labels . 'tx_genealogy_domain_model_furthername.';

return [
    'ctrl' => [
        'title' => $labels . 'tx_genealogy_domain_model_furthername',
        'label' => 'surname',
        'label_userFunc' => NameTypeUserFunc::class . '->buildRecordTitle',
        'hideTable' => true,
        'sortby' => 'sorting',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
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
        'searchFields' => 'given_names, surname, comment',
        'typeicon_classes' => [
            'default' => 'gy-furthername-icon',
        ],
    ],
    'columns' => [
        'person' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'name_type' => [
            'exclude' => true,
            'label' => $labelPrefix . 'name_type',
            'description' => $labelPrefix . 'name_type.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => ''],
                ],
                'itemsProcFunc' => NameTypeUserFunc::class . '->addItems',
                'required' => true,
                'default' => '',
                'dbFieldLength' => 60,
            ],
        ],
        // Plain text, so these names do not become part of the lists of given names and surnames.
        'given_names' => [
            'exclude' => true,
            'label' => $labelPrefix . 'given_names',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'surname' => [
            'exclude' => true,
            'label' => $labelPrefix . 'surname',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'name_source' => [
            'exclude' => true,
            'label' => $labelPrefix . 'name_source',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_source',
                'size' => 2,
                'maxitems' => 9999,
                'fieldWizard' => [
                    'tableList' => ['disabled' => true],
                    'recordsOverview' => ['disabled' => true],
                ],
                'fieldControl' => [
                    'editPopup' => ['disabled' => false],
                    'addRecord' => ['disabled' => false],
                    'listModule' => ['disabled' => true],
                ],
            ],
        ],
        'comment' => [
            'exclude' => true,
            'label' => $labelPrefix . 'comment',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 2,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
    ],
    'palettes' => [
        'name' => [
            'showitem' => '
                name_type,
                --linebreak--,
                given_names, surname,
                --linebreak--,
                name_source, comment',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;' . $labels . 'tx_genealogy_domain_model_furthername,
                    --palette--;;name,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language,
                    sys_language_uid,
                    l10n_parent,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
                    hidden,
                    starttime,
                    endtime',
        ],
    ],
];
