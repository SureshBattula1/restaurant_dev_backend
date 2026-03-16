<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WebSocket Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for real-time WebSocket connections
    |
    */

    'driver' => env('WEBSOCKET_DRIVER', 'pusher'), // pusher or laravel-websockets

    'pusher' => [
        'enabled' => env('PUSHER_ENABLED', false),
        'app_id' => env('PUSHER_APP_ID'),
        'key' => env('PUSHER_APP_KEY'),
        'secret' => env('PUSHER_APP_SECRET'),
        'cluster' => env('PUSHER_APP_CLUSTER', 'mt1'),
        'encrypted' => env('PUSHER_ENCRYPTED', true),
    ],

    'laravel-websockets' => [
        'enabled' => env('LARAVEL_WEBSOCKETS_ENABLED', false),
        'port' => env('LARAVEL_WEBSOCKETS_PORT', 6001),
        'host' => env('LARAVEL_WEBSOCKETS_HOST', '127.0.0.1'),
    ],

    'channels' => [
        'kitchen_orders' => 'kitchen-orders',
        'order_updates' => 'order-updates',
        'low_stock_alerts' => 'low-stock-alerts',
    ],
];




