<?php

declare(strict_types=1);

use KBM\Genealogy\Backend\Form\Element\ReloadIfNeededElement;
use KBM\Genealogy\UserFuncs\EventTypeUserFunc;

$labels = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:';
$labelPrefix = $labels . 'tx_genealogy_domain_model_event.';

/**
 * Field for a day, a month or a year
 */
$buildNumberField = static function (string $label, int $upper, string $displayCond = '') use ($labelPrefix): array {
    $field = [
        'exclude' => true,
        'label' => $labelPrefix . $label,
        'config' => [
            'type' => 'number',
            'size' => 4,
            'default' => 0,
            'range' => [
                'lower' => 0,
                'upper' => $upper,
            ],
        ],
    ];

    return $displayCond === '' ? $field : $field + ['displayCond' => $displayCond];
};

/**
 * Field for related records of the data folder
 */
$buildRelationField = static fn (string $label, string $table, int $size, int $maxItems): array => [
    'exclude' => true,
    'label' => $labelPrefix . $label,
    'config' => [
        'type' => 'group',
        'allowed' => $table,
        'size' => $size,
        'maxitems' => $maxItems,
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
];

$hasSecondDate = 'FIELD:event_precision:IN:3,7';

return [
    'ctrl' => [
        'title' => $labels . 'tx_genealogy_domain_model_event',
        'label' => 'event_type',
        // The title in lists contains the person or couple, the form of a person does not need it.
        'label_userFunc' => EventTypeUserFunc::class . '->buildListTitle',
        'formattedLabel_userFunc' => EventTypeUserFunc::class . '->buildInlineTitle',
        // The order within a person or marriage is part of their fields, see "foreign_sortby" there. With "sortby" here,
        // the list module would mix the events of all people and offer to move them.
        'default_sortby' => 'person, marriage, sorting',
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
        'searchFields' => 'event_name, event_text, comment',
        'typeicon_classes' => [
            'default' => 'gy-event-icon',
        ],
    ],
    'columns' => [
        // An event belongs either to a person or to a marriage.
        'person' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'marriage' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'event_type' => [
            'exclude' => true,
            'label' => $labelPrefix . 'event_type',
            'description' => $labelPrefix . 'event_type.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                // Reload only if other fields are needed
                ReloadIfNeededElement::OPTION => ['other'],
                'items' => [
                    ['label' => '', 'value' => ''],
                ],
                'itemsProcFunc' => EventTypeUserFunc::class . '->addItems',
                'required' => true,
                'default' => '',
                'dbFieldLength' => 60,
            ],
        ],
        'event_name' => [
            'exclude' => true,
            'label' => $labelPrefix . 'event_name',
            'description' => $labelPrefix . 'event_name.description',
            'displayCond' => 'FIELD:event_type:=:other',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 100,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'event_text' => [
            'exclude' => true,
            'label' => $labelPrefix . 'event_text',
            'description' => $labelPrefix . 'event_text.description',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
        'event_day' => $buildNumberField('event_day', 31),
        'event_month' => $buildNumberField('event_month', 12),
        'event_year' => $buildNumberField('event_year', 9999),
        'event_precision' => [
            'exclude' => true,
            'label' => $labelPrefix . 'event_precision',
            'description' => $labelPrefix . 'event_precision.description',
            'onChange' => 'reload',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                // Reload only if other fields are needed
                ReloadIfNeededElement::OPTION => [3, 7],
                'items' => array_map(
                    static fn (int $precision): array => ['label' => $labels . 'person.precision.I.' . $precision, 'value' => $precision],
                    range(0, 7)
                ),
                'default' => 0,
            ],
        ],
        'event_day_two' => $buildNumberField('event_day_two', 31, $hasSecondDate),
        'event_month_two' => $buildNumberField('event_month_two', 12, $hasSecondDate),
        'event_year_two' => $buildNumberField('event_year_two', 9999, $hasSecondDate),
        'event_location' => $buildRelationField('event_location', 'tx_genealogy_domain_model_location', 1, 1),
        'event_source' => $buildRelationField('event_source', 'tx_genealogy_domain_model_source', 2, 9999),
        'comment' => [
            'exclude' => true,
            'label' => $labelPrefix . 'comment',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 4,
                'eval' => 'trim',
                'default' => '',
            ],
        ],
    ],
    'palettes' => [
        'type' => [
            'showitem' => '
                event_type, event_name,
                --linebreak--,
                event_text',
        ],
        'date' => [
            'description' => $labels . 'event.residence.note',
            'showitem' => '
                event_day, event_month, event_year,
                --linebreak--,
                event_precision,
                --linebreak--,
                event_day_two, event_month_two, event_year_two',
        ],
        'details' => [
            'showitem' => '
                event_location, event_source,
                --linebreak--,
                comment',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;' . $labels . 'tx_genealogy_domain_model_event,
                    --palette--;;type,
                    --palette--;;date,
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
