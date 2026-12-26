<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'funcamp_store' => [
        'web_origin' => env('FUNCAMP_STORE_WEB_ORIGIN', 'https://store.funcamp.ae'),
    ],

    'paymennt' => [
        'api_key' => env('PAYMENNT_API_KEY'),
        'api_secret' => env('PAYMENNT_API_SECRET'),
        'api_id' => env('PAYMENNT_API_ID'),
        'webhook_secret' => env('PAYMENNT_WEBHOOK_SECRET'),
        'test_mode' => env('PAYMENNT_TEST_MODE', true),
    ],

    'hypersender' => [
        'instance_id' => env('HYPERSENDER_INSTANCE_ID', '9fdc1b0e-9b1f-4ef8-970f-bf7a08eaa39b'),
        'api_url' => env('HYPERSENDER_API_URL', 'https://app.hypersender.com'),
        'token' => env('HYPERSENDER_TOKEN', '613|XQMaOgnZNTRrrxB5CMR77WDscYAHSTodIe8vQp6K663e00ee'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/google/callback',
    ],
    'apple' => [
    'client_id' => env('APPLE_CLIENT_ID'),
    'client_secret' => env('APPLE_CLIENT_SECRET'),
    'redirect' => env('APPLE_REDIRECT_URI')
    ],

];
