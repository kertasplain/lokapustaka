<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'perpusnas' => [
        'base_url' => env('PERPUSNAS_BASE_URL', 'https://data.perpusnas.go.id'),
        'endpoint' => env('PERPUSNAS_SYNC_ENDPOINT'),
        'token' => env('PERPUSNAS_API_TOKEN'),
        'kabupaten_kode' => env('PERPUSNAS_KABUPATEN_KODE', '3308'),
        'timeout' => (int) env('PERPUSNAS_SYNC_TIMEOUT', 30),
    ],

    'inlislite' => [
        'ssh_host' => env('INLISLITE_SSH_HOST', ''),
    ],

];
