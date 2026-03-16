<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for payment gateways (Razorpay and Stripe)
    |
    */

    'default_gateway' => env('PAYMENT_DEFAULT_GATEWAY', 'razorpay'),

    'razorpay' => [
        'enabled' => env('RAZORPAY_ENABLED', false),
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'stripe' => [
        'enabled' => env('STRIPE_ENABLED', false),
        'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'payment_methods' => [
        'cash' => 'Cash',
        'card' => 'Card',
        'upi' => 'UPI',
        'razorpay' => 'Razorpay',
        'stripe' => 'Stripe',
    ],
];




