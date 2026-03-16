<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Inventory Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for inventory management
    |
    */

    'auto_deduct_on_sale' => env('INVENTORY_AUTO_DEDUCT_ON_SALE', true),
    'low_stock_threshold' => env('INVENTORY_LOW_STOCK_THRESHOLD', 10),
    'expiry_tracking_enabled' => env('INVENTORY_EXPIRY_TRACKING_ENABLED', true),
    'expiry_alert_days' => env('INVENTORY_EXPIRY_ALERT_DAYS', 7),
    'stock_adjustment_enabled' => env('INVENTORY_STOCK_ADJUSTMENT_ENABLED', true),
    'stock_transfer_enabled' => env('INVENTORY_STOCK_TRANSFER_ENABLED', true),
    'fifo_enabled' => env('INVENTORY_FIFO_ENABLED', false),
    'lifo_enabled' => env('INVENTORY_LIFO_ENABLED', false),
    'default_cost_method' => env('INVENTORY_DEFAULT_COST_METHOD', 'average'),
];




