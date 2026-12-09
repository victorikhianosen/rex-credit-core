<?php

return [
    'card_commission' => [
        'mode' => 'percentage', // percentage|flat
        'percentage_rate' => 0.01,
        'percentage_cap' => 2000,
        'flat_fee' => 100,
        'rex_take_rate' => 0.20,
        'aggregator_take_rate' => 0.20,
    ],
    'transfer_commission' => [
        'rate' => 0.015,
        'cap' => 100,
        'rex_take_rate' => 0.30,
        'aggregator_take_rate' => 0.30,
    ],
    // Optional borrower overrides keyed by borrower id:
    // [123 => ['mode' => 'flat', 'flat_fee' => 100]]
    'borrower_card_pricing_overrides' => [],
    // Split of the business-development pool across the merchant's upline
    // (merchant → BRM → BDO → RM). Percents are normalised against their sum.
    // Per-company override: system_params commission_role_percent_{role}.
    // Aggregators are not listed — they take 100% of the BD pool.
    // Never change without business sign-off.
    'roles' => [
        'brm' => [
            'label' => 'BRM',
            'percent' => 80,
        ],
        'bdo' => [
            'label' => 'BDO',
            'percent' => 13,
        ],
        'rm' => [
            'label' => 'RM',
            'percent' => 7,
        ],
    ],
    'transaction_type_map' => [
        'inward' => ['inward', 'inward_transfer', 'transfer_in'],
        'outward' => ['outward', 'outward_transfer', 'transfer_out'],
        'card' => ['card', 'pos', 'card_payment'],
    ],
];
