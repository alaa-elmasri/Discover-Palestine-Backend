<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | MyMemory Translation
    |--------------------------------------------------------------------------
    */

    'mymemory' => [
        'base_url' => env(
            'MYMEMORY_BASE_URL',
            'https://api.mymemory.translated.net'
        ),
        'langpair' => 'ar|en',
        'timeout' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenStreetMap Nominatim
    |--------------------------------------------------------------------------
    */

    'nominatim' => [
        'base_url' => env(
            'NOMINATIM_BASE_URL',
            'https://nominatim.openstreetmap.org'
        ),

        'user_agent' => env(
            'NOMINATIM_USER_AGENT',
            'DiscoverPalestine/1.0 (+https://discover-palestine-frontend.onrender.com)'
        ),

        'referer' => env(
            'NOMINATIM_REFERER',
            'https://discover-palestine-frontend.onrender.com'
        ),

        'countrycodes' => 'ps',
        'timeout' => 15,
    ],

];
