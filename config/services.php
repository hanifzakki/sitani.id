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

    'plts' => [
        'provider' => env('PLTS_PROVIDER', 'deye_cloud'),
        'base_url' => env('PLTS_API_BASE_URL', ''),
        'app_id' => env('PLTS_APP_ID', ''),
        'app_secret' => env('PLTS_APP_SECRET', ''),
        'email' => env('PLTS_ACCOUNT_EMAIL', ''),
        'password' => env('PLTS_ACCOUNT_PASSWORD', ''),
        'inverter_sn' => env('PLTS_INVERTER_SN', '2605282430'),
        'logger_sn' => env('PLTS_LOGGER_SN', '1245104467'),
        'station_id' => env('PLTS_STATION_ID', ''),
    ],

];
