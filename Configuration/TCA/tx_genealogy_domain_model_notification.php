<?php

declare(strict_types=1);

use KBM\Genealogy\Notification\OccasionTexts;
use KBM\Genealogy\Notification\Subscription;

$field = OccasionTexts::LABELS . 'field.';
$check = static fn (string $name, int $default, bool $hasDescription = false): array => [
    'exclude' => true,
    'label' => $field . $name,
    'config' => [
        'type' => 'check',
        'renderType' => 'checkboxToggle',
        'default' => $default,
    ],
    ...($hasDescription ? ['description' => $field . $name . '.description'] : []),
];
$input = static fn (string $name, bool $isRequired): array => [
    'exclude' => true,
    'label' => $field . $name,
    'config' => [
        'type' => 'input',
        'size' => 40,
        'max' => 255,
        'eval' => 'trim',
        'required' => $isRequired,
    ],
];

return [
    'ctrl' => [
        'title' => OccasionTexts::LABELS . 'table',
        'label' => 'title',
        'default_sortby' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        // The emails contain data of all people of a tree, also for users who have no access to its folder.
        'adminOnly' => true,
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'searchFields' => 'title, recipient_name, recipient_email',
        'typeicon_classes' => [
            'default' => 'gy-notification-icon',
        ],
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label' => $field . 'hidden',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    ['label' => '', 'invertStateDisplay' => true],
                ],
                'default' => 0,
            ],
        ],
        'title' => [...$input('title', true), 'description' => $field . 'title.description'],
        'recipient_name' => $input('recipient_name', false),
        'recipient_email' => [
            'exclude' => true,
            'label' => $field . 'recipient_email',
            'description' => $field . 'recipient_email.description',
            'config' => [
                'type' => 'email',
                'size' => 40,
                'required' => true,
            ],
        ],
        'email_language' => [
            'exclude' => true,
            'label' => $field . 'email_language',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $field . 'email_language.en', 'value' => 'en'],
                    ['label' => $field . 'email_language.de', 'value' => 'de'],
                ],
                'default' => 'en',
                'dbFieldLength' => 10,
            ],
        ],
        'people' => [
            'exclude' => true,
            'label' => $field . 'people',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_genealogy_domain_model_person',
                'size' => 4,
                'minitems' => 1,
                'maxitems' => 100,
            ],
        ],
        'scope' => [
            'exclude' => true,
            'label' => $field . 'scope',
            'description' => $field . 'scope.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => array_map(
                    static fn (int $scope): array => ['label' => $field . 'scope.' . $scope, 'value' => $scope],
                    [Subscription::SCOPE_PEOPLE, Subscription::SCOPE_PROGENY, Subscription::SCOPE_PARTNERS]
                ),
                'default' => Subscription::SCOPE_PARTNERS,
            ],
        ],
        'generations' => [
            'exclude' => true,
            'label' => $field . 'generations',
            'description' => $field . 'generations.description',
            'config' => [
                'type' => 'number',
                'size' => 5,
                'range' => ['lower' => 0, 'upper' => 50],
                'default' => 0,
            ],
        ],
        'birthdays' => $check('birthdays', 1),
        'weddings' => $check('weddings', 1),
        'days_before' => [
            'exclude' => true,
            'label' => $field . 'days_before',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectCheckBox',
                'items' => array_map(
                    static fn (int $days): array => ['label' => $field . 'days_before.' . $days, 'value' => $days],
                    [0, 1, 3, 7, 14, 30]
                ),
                'minitems' => 1,
                'default' => '0',
                'dbFieldLength' => 100,
            ],
        ],
        'only_round' => $check('only_round', 0, true),
        'show_contacts' => $check('show_contacts', 0),
        'detail_page' => [
            'exclude' => true,
            'label' => $field . 'detail_page',
            'description' => $field . 'detail_page.description',
            'config' => [
                'type' => 'group',
                'allowed' => 'pages',
                'size' => 1,
                'maxitems' => 1,
                'relationship' => 'manyToOne',
            ],
        ],
        // Written by the command
        'last_run' => [
            'label' => $field . 'last_run',
            'config' => [
                'type' => 'input',
                'size' => 12,
                'max' => 10,
                'readOnly' => true,
                'default' => '',
            ],
        ],
    ],
    'palettes' => [
        'recipient' => ['showitem' => 'recipient_name, recipient_email, --linebreak--, email_language'],
        'scope' => ['showitem' => 'scope, generations'],
        'occasions' => ['showitem' => 'birthdays, weddings, only_round'],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                title, hidden,
                --palette--;;recipient,
                people,
                --palette--;;scope,
                --palette--;;occasions,
                days_before,
                --div--;' . OccasionTexts::LABELS . 'tab.contents,
                    show_contacts, detail_page, last_run',
        ],
    ],
];
