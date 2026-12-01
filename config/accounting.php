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

    'expense_types' => [
        'opex' => 'OPEX',
        'capex' => 'CAPEX',
        'deposit' => 'Deposit',
        'tax' => 'Tax',
        'transfer' => 'Transfer',
        'advance' => 'Advance',
    ],

    'expense_settlements' => [
        'cash_out' => 'Cash out',
        'netted_from_payout' => 'Netted from payout',
    ],

];