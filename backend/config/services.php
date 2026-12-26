<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => env('SES_REGION', 'us-east-1'),
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'stripe' => [
        'model' => App\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'razorpay' => [
        'key'            => env('RAZORPAY_KEY_ID'),
        'key_id'         => env('RAZORPAY_KEY_ID'),
        'key_secret'     => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'cashfree' => [
        'app_id'     => env('CASHFREE_APP_ID'),
        'secret_key' => env('CASHFREE_SECRET_KEY'),
    ],

    'meta_whatsapp' => [
        'verify_token'         => env('META_WHATSAPP_VERIFY_TOKEN'),
        'webhook_verify_token' => env('META_WHATSAPP_VERIFY_TOKEN'),
        'app_secret'           => env('META_WHATSAPP_APP_SECRET'),
        'mock_delivery'        => filter_var(env('MOCK_WHATSAPP_DELIVERY', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'security_webhook' => [
        'url' => env('SECURITY_WEBHOOK_URL'),
    ],

    'security' => [
        'admin_phone' => env('SECURITY_ALERT_PHONE'),
    ],

];
