<?php

return [
    'report_chunk_size' => (int) env('EXPORT_REPORT_CHUNK_SIZE', 75),

    'queue' => env('EXPORT_QUEUE', 'default'),
    'queue_connection' => env('EXPORT_QUEUE_CONNECTION', 'database'),
    'file_ttl_hours' => (int) env('EXPORT_FILE_TTL_HOURS', 24),
    'download_url_expiry_minutes' => (int) env('EXPORT_DOWNLOAD_URL_EXPIRY_MINUTES', 15),
    'progress_update_interval_seconds' => (float) env('EXPORT_PROGRESS_UPDATE_INTERVAL', 1),

    'company_name' => env('EXPORT_COMPANY_NAME', 'PFD ENORSIA UK LTD'),

    'types' => [
        'chart_expenses' => [
            'label' => 'Expenses',
            'permission' => 'accounting.expenses.export',
            'filename_prefix' => 'Expenses',
            'route' => 'admin.accounting.expenses.index',
        ],
        'chart_expense_summary' => [
            'label' => 'Expense Summary',
            'permission' => 'accounting.ledger.export',
            'filename_prefix' => 'Expense Summary',
            'route' => 'admin.accounting.ledger.index',
        ],
        'chart_expense_summary_details' => [
            'label' => 'Expense Summary with Details',
            'permission' => 'accounting.ledger.export',
            'filename_prefix' => 'Expense Summary with Details',
            'route' => 'admin.accounting.ledger.index',
        ],
    ],
];
