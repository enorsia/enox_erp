<?php

return [

    // Default guard
    'default_guard' => env('PERMISSION_DEFAULT_GUARD', config('auth.defaults.guard', 'web')),

    'labels' => [
        'modules' => [
            'authentication' => 'Authentication',
            'general' => 'General',
            'ecommerce' => 'Ecommerce',
            'ecom_tracker' => 'Ecom Tracker',
            'settings' => 'Settings',
            'accounting' => 'Accounting',
        ],
        'resources' => [
            'accounting' => [
                'offices' => 'Offices',
                'expense_categories' => 'Expense Categories',
                'fx_rates' => 'FX Rates',
                'expenses' => 'Expenses',
                'assets' => 'Fixed assets',
            ],
            'ecommerce' => [
                'wh_stock_in_out' => 'WH Stock In/Out',
                'ctr_summary' => 'CTR Summary',
                'ranking_products' => 'Ranking Products',
                'department_product_sales' => 'Style Sold',
            ],
            'ecom_tracker' => [
                'dashboard' => 'Store Performance',
                'activity' => 'User Activity',
            ],
        ],
    ],

    // Permission map
    'map' => [

        // AUTHENTICATION MODULE
        'authentication' => [
            'users' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'roles' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'activity_logs' => [
                'guard' => 'web',
                'actions' => ['index', 'show'],
            ]

        ],

        // GENERAL MODULE
        'general' => [
            'dashboard' => [
                'guard' => 'web',
                'actions' => ['index'],
            ],
            'chart' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete', 'approve', 'import', 'bulk_edit', 'export'],
            ],
            'fabrication' => [
                'guard' => 'web',
                'actions' => ['index', 'create'],
            ],
            'expense' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'delete'],
            ],
            'forecasting' => [
                'guard' => 'web',
                'actions' => ['index', 'show','enox', 'dbz','dbz_irl','amz_uk','rkm','spr_uk'],
            ],
            'discounts' => [
                'guard' => 'web',
                'actions' => ['index', 'show', 'update', 'approve', 'sent_mail'],
            ],
            'return_reason_type' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'sale_platform' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'monthly_budget' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'daily_sale' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'daily_return' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete'],
            ],
            'sale_tracking' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'delete'],
            ],
        ],

        // ECOMMERCE MODULE
        'ecommerce' => [
            'wh_stock_in_out' => [
                'guard' => 'web',
                'actions' => ['index', 'export'],
            ],
            'ctr_summary' => [
                'guard' => 'web',
                'actions' => ['index', 'export'],
            ],
            'ranking_products' => [
                'guard' => 'web',
                'actions' => ['index', 'export'],
            ],
            'department_product_sales' => [
                'guard' => 'web',
                'actions' => ['index', 'export'],
            ],
        ],

        // ECOM TRACKER MODULE
        'ecom_tracker' => [
            'dashboard' => [
                'guard' => 'web',
                'actions' => ['index'],
            ],
            'activity' => [
                'guard' => 'web',
                'actions' => ['index', 'show', 'export'],
            ],
        ],

        // SETTINGS MODULE
        'settings' => [
            'platforms' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'delete'],
            ],
        ],

        // ACCOUNTING MODULE
        'accounting' => [
            'offices' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete', 'manage_system', 'export'],
            ],
            'expense_categories' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete', 'manage_system', 'export'],
            ],
            'fx_rates' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete', 'export'],
            ],
            'expenses' => [
                'guard' => 'web',
                'actions' => ['index', 'create', 'edit', 'show', 'delete', 'capitalize'],
            ],
            'assets' => [
                'guard' => 'web',
                'actions' => ['index', 'show', 'post_depreciation'],
            ],
        ],

    ],
];
