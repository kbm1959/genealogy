<?php

declare(strict_types=1);

use KBM\Genealogy\UserFuncs\SourceDetailUserFunc;

$labels = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:';
$labelPrefix = $labels . 'tx_genealogy_domain_model_sourcedetail.';

return [
    'ctrl' => [
        'title' => $labels . 'tx_genealogy_domain_model_sourcedetail',
        'label' => 'page',
        'label_userFunc' => SourceDetailUserFunc::class . '->buildRecordTitle',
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
        'searchFields' => 'page, quote, comment',
        'typeicon_classes' => [
            'default' => 'gy-sourcedetail-icon',
        ],
    ],
    'columns' => [
        // The owner, only one of these columns is used, see SourceDetails
        'person' => ['config' => ['type' => 'passthrough']],
        'marriage' => ['config' => ['type' => 'passthrough']],
        // Not part of the form. As references, they are corrected if a person is copied.
        'event' => [
            'config' => ['type' => 'group', 'allowed' => 'tx_genealogy_domain_model_event', 'size' => 1, 'maxitems' => 1, 'default' => 0],
        ],
        'furthername' => [
            'config' => ['type' => 'group', 'allowed' => 'tx_genealogy_domain_model_furthername', 'size' => 1, 'maxitems' => 1, 'default' => 0],
        ],
        // The form selects the fact together with the source, see SourceDetailFormDataProvider
        'fact' => [
            'exclude' => true,
            'label' => $labelPrefix . 'fact',
            'description' => $labelPrefix . 'fact.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => ''],
                ],
                'itemsProcFunc' => SourceDetailUserFunc::class . '->addItems',
                'default' => '',
                'dbFieldLength' => 20,
            ],
        ],
        // Not part of the form, the field "fact" sets it
        'source' => [
            'label' => $labelPrefix . 'source',
            'config' => ['type' => 'group', 'allowed' => 'tx_genealogy_domain_model_source', 'size' => 1, 'maxitems' => 1, 'default' => 0],
        ],
        'page' => [
            'exclude' => true,
            'label' => $labelPrefix . 'page',
            'description' => $labelPrefix . 'page.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'quote' => [
            'exclude' => true,
            'label' => $labelPrefix . 'quote',
            'description' => $labelPrefix . 'quote.description',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 3,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'source_link' => [
            'exclude' => true,
            'label' => $labelPrefix . 'source_link',
            'description' => $labelPrefix . 'source_link.description',
            'config' => [
                'type' => 'link',
                'allowedTypes' => ['page', 'url', 'file'],
            ],
        ],
        'comment' => [
            'exclude' => true,
            'label' => $labelPrefix . 'comment',
            'description' => $labelPrefix . 'comment.description',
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
        'details' => [
            'showitem' => '
                fact,
                --linebreak--,
                page, source_link,
                --linebreak--,
                quote, comment',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;' . $labels . 'tx_genealogy_domain_model_sourcedetail,
                    --palette--;;details,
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
