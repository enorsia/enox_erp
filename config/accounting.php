<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System office codes
    |--------------------------------------------------------------------------
    |
    | Seeded configuration offices. These require accounting.offices.manage_system
    | to update or delete via the CRUD UI.
    |
    */
    'system_office_codes' => [
        '10000',
        '20000',
        '30000',
    ],

    // Child offices that may own expense categories (excludes parent company 10000).
    'expense_category_office_codes' => [
        '20000',
        '30000',
    ],

    'currencies' => [
        'GBP' => 'GBP — British Pound',
        'BDT' => 'BDT — Bangladeshi Taka',
    ],

    // Currencies that have monthly FX rates (GBP is implicit 1).
    'fx_rate_currencies' => [
        'BDT' => 'BDT — Bangladeshi Taka per 1 GBP',
    ],

    'expense_types' => [
        'opex' => 'Operating Expense',
        'capex' => 'Capital Expenditure',
        'tax' => 'Tax Payment',
        'deposit' => 'Deposit',
        'advance' => 'Advance Payment',
        'transfer' => 'Internal Transfer',
    ],

    'expense_settlements' => [
        'cash_out' => 'Cash out',
        'netted_from_payout' => 'Netted from payout',
    ],

    'depreciation_system_category_name' => 'Depreciation expense (system)',

    'depreciation_schedule' => [
        'timezone' => env('ACCOUNTING_SCHEDULE_TZ', 'Europe/London'),
        'enabled' => (bool) env('ACCOUNTING_DEPRECIATION_SCHEDULE', true),
    ],

    // Marketplace / processor for opex netted from payout (fees deducted on settlement).
    'payout_channels' => [
        'amazon' => 'Amazon',
        'debenhams' => 'Debenhams',
        'worldpay' => 'Worldpay',
        'ebay' => 'eBay',
        'etsy' => 'Etsy',
        'other' => 'Other marketplace',
    ],

    /*
    |--------------------------------------------------------------------------
    | Manual expense entry rules by category transaction type
    |--------------------------------------------------------------------------
    */
    'expense_entry_rules' => [
        'opex' => [
            'allow_netted_settlement' => true,
            'require_payment_method' => false,
            'require_reference' => false,
            'allow_recovery_link' => true,
        ],
        'capex' => [
            'allow_netted_settlement' => false,
            'require_payment_method' => true,
            'require_reference' => true,
            'show_po' => true,
            'show_asset_reference' => true,
        ],
        'tax' => [
            'allow_netted_settlement' => false,
            'require_payment_method' => true,
            'require_reference' => true,
            'require_tax_period' => true,
        ],
        'deposit' => [
            'allow_netted_settlement' => false,
            'require_payment_method' => true,
            'require_reference' => true,
            'show_counterparty' => true,
            'allow_recovery_link' => true,
        ],
        'advance' => [
            'allow_netted_settlement' => false,
            'require_payment_method' => true,
            'require_reference' => true,
            'show_counterparty' => true,
            'allow_recovery_link' => true,
        ],
        'transfer' => [
            'allow_netted_settlement' => false,
            'require_payment_method' => false,
            'require_reference' => true,
            'show_transfer_offices' => true,
        ],
    ],

    /*
    | Payment methods per expense office (acc_offices.code). Stored value is the array key.
    */
    'payment_methods' => [
        '20000' => [
            'bank' => 'Bank',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'cash' => 'Cash',
            'card' => 'Card',
            'cheque' => 'Cheque',
            'mobile_banking' => 'Mobile banking',
        ],
        '30000' => [
            'bank' => 'Bank',
            'card' => 'Card',
            'cash' => 'Cash',
            'bank_transfer' => 'Bank transfer',
            'paypal' => 'PayPal',
            'worldpay' => 'Worldpay',
            'direct_debit' => 'Direct debit',
            'cheque' => 'Cheque',
        ],
    ],

];