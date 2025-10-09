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

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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
    | DataForSEO API Konfiguration
    |--------------------------------------------------------------------------
    |
    | Hier konfigurierst du den Zugang zur DataForSEO API.
    | Melde dich bei dataforseo.com an und hole dir deine Zugangsdaten!
    |
    */
    'dataforseo' => [
        // Deine Login-Daten von DataForSEO
        'login' => env('DATAFORSEO_LOGIN', 'sascha@saschafix.de'),
        'password' => env('DATAFORSEO_PASSWORD', '83a38306b2a9132f'),
        
        // true = Sandbox (kostenlos, Testdaten)
        // false = Production (kostet Geld, echte Daten)
        'sandbox' => env('DATAFORSEO_SANDBOX', true),
    ],



];
