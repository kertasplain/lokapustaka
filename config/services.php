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

    'hcaptcha' => [
        'site_key' => env('HCAPTCHA_SITE_KEY', ''),
        'secret_key' => env('HCAPTCHA_SECRET_KEY', ''),
        'verify_url' => env('HCAPTCHA_VERIFY_URL', 'https://api.hcaptcha.com/siteverify'),
        'timeout' => (int) env('HCAPTCHA_TIMEOUT', 8),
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
        'ssh_port' => env('INLISLITE_SSH_PORT', ''),
        'ssh_username' => env('INLISLITE_SSH_USERNAME', ''),
        'ssh_auth_type' => env('INLISLITE_SSH_AUTH_TYPE', ''),
        'ssh_password' => env('INLISLITE_SSH_PASSWORD', ''),
        'ssh_private_key' => env('INLISLITE_SSH_PRIVATE_KEY', ''),
        'ssh_passphrase' => env('INLISLITE_SSH_PASSPHRASE', ''),
        'db_host' => env('INLISLITE_DB_HOST', ''),
        'db_port' => env('INLISLITE_DB_PORT', ''),
        'db_database' => env('INLISLITE_DB_DATABASE', ''),
        'db_username' => env('INLISLITE_DB_USERNAME', ''),
        'db_password' => env('INLISLITE_DB_PASSWORD', ''),
        'mysql_binary' => env('INLISLITE_MYSQL_BINARY', ''),
    ],

];
