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

    /*
     * PagBank - pagamentos PIX dos planos recorrentes do Guia.
     * O webhook é validado com SHA-256 do token + payload bruto
     * (header x-authenticity-token).
     */
    'pagbank' => [
        'token' => env('PAGBANK_TOKEN'),
        'sandbox' => env('PAGBANK_SANDBOX', true),
        'webhook_url' => env('PAGBANK_WEBHOOK_URL'),
        'reference_prefix' => env('PAGBANK_REFERENCE_PREFIX', 'ubatubatimes'),
    ],

    'make' => [
        'webhook' => env('MAKE_WEBHOOK_URL'),
        'news_webhook' => env('MAKE_NEWS_WEBHOOK_URL'),
    ],

    /*
     * Meta Graph API (Instagram/Facebook). Usado pela página "Anuncie"
     * para exibir seguidores, alcance, impressões e views de Reels/Stories.
     * Sem token/IDs configurados o serviço retorna vazio e a página apenas
     * esconde os blocos sociais (nunca quebra).
     */
    'meta' => [
        'graph_version' => env('META_GRAPH_VERSION', 'v23.0'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'instagram_user_id' => env('META_INSTAGRAM_USER_ID'),
        'facebook_page_id' => env('META_FACEBOOK_PAGE_ID'),
        'cache_minutes' => env('META_CACHE_MINUTES', 60),
    ],

    'cetesb' => [
        'query_url' => env('CETESB_QUERY'),
    ],

];
