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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'tide' => [
        'key' => env('TIDE_KEY'),
    ],

    'paghiper' => [
        'api_key' => env('PAGHIPER_API_KEY'),
        'token' => env('PAGHIPER_TOKEN'),
        'sandbox' => env('PAGHIPER_SANDBOX', true),
    ],

    'make' => [
        'webhook' => env('MAKE_WEBHOOK_URL'),
        'news_webhook' => env('MAKE_NEWS_WEBHOOK_URL'),
    ],

    'cetesb' => [
        'query_url' => env('CETESB_QUERY'),
    ],

];
