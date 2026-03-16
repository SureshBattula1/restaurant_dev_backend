<?php

return [
    /*
    |--------------------------------------------------------------------------
    | POS Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the Point of Sale system
    |
    */

    'default_tax_rate' => env('POS_DEFAULT_TAX_RATE', 0),
    'default_currency' => env('POS_DEFAULT_CURRENCY', 'INR'),
    'currency_symbol' => env('POS_CURRENCY_SYMBOL', '₹'),
    'barcode_scanner_enabled' => env('POS_BARCODE_SCANNER_ENABLED', true),
    'table_management_enabled' => env('POS_TABLE_MANAGEMENT_ENABLED', true),
    'kot_enabled' => env('POS_KOT_ENABLED', true),
    'split_billing_enabled' => env('POS_SPLIT_BILLING_ENABLED', true),
    'receipt_printer_enabled' => env('POS_RECEIPT_PRINTER_ENABLED', true),
    'receipt_template' => env('POS_RECEIPT_TEMPLATE', 'default'),
    'invoice_prefix' => env('POS_INVOICE_PREFIX', 'INV'),
    'sale_number_prefix' => env('POS_SALE_NUMBER_PREFIX', 'SALE'),
    'max_suspended_sales' => env('POS_MAX_SUSPENDED_SALES', 100),
];




