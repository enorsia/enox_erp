<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enorsia shop database (read replica)
    |--------------------------------------------------------------------------
    |
    | Points at the enorsia_v2 MySQL replica on Enox Suite. Use Enox::table()
    | for reporting queries (orders, products, departments). No migrations.
    */
    'database_connection' => env('ENOX_DB_CONNECTION', 'enox'),

    'shop_base_url' => env('ENORSIA_SHOP_BASE_URL', 'https://enorsia.com'),

    'base_url' => env('ENOX_API_BASE_URL'),
    'api_key' => env('ENOX_API_KEYS'),
    'timeout' => 40,
    'ranking_products_export_timeout' => (int) env('ENOX_RANKING_EXPORT_TIMEOUT', 120),
    'retry' => 2,
    'headers' => [
        'Accept' => 'application/json',
        'X-INTERNAL-KEY' => env('ENOX_API_KEY'),
    ],
    'endpoints' => [
        'fabrications' => 'fabrications',
        'fabrications_store' => 'fabrications/store',
        'selling_chart_ecom_products' => 'selling-chart/get-ecom-products',
        'selling_chart_lookup_names' => 'selling-chart/get-lookup-names',
        'selling_chart_product_categories' => 'selling-chart/get-product-categories',
        'selling_chart_color_by_search' => 'selling-chart/get-color-by-search',
        'selling_chart_sizes_by_category' => 'selling-chart/get-sizes-by-category',
        'selling_chart_po_histories' => 'selling-chart/get-po-histories',
        'style_stock_report' => 'styles/stock',
        'style_alert_detail' => 'styles/alert',
        'selling_chart_update_discount' => 'selling-chart/update-discount',
        'tracking_site_settings' => 'tracking/site-settings',
        'tracking_products_total_sold' => 'tracking/products/total-sold',
        'tracking_ranking_products' => 'tracking/ranking-products',
        'tracking_listing_contexts' => 'tracking/listing-contexts',
    ]
];
