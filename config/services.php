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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com'), // proxy / testing
        'timeout' => (int) env('GEMINI_TIMEOUT', 60),
    ],

    // AI fitness assistant: "gemini" or "openai".
    'assistant' => [
        'provider' => env('ASSISTANT_PROVIDER', 'gemini'),
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    // Chargily Pay V2 (EDAHABIA / CIB). mode: test | live
    'chargily' => [
        'secret' => env('CHARGILY_SECRET_KEY'),
        'mode' => env('CHARGILY_MODE', 'test'),
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    // Video calls. Default public Jitsi; set JaaS keys (8x8.vc) or your own JITSI_DOMAIN for production.
    'jitsi' => [
        'domain' => env('JITSI_DOMAIN', 'meet.jit.si'),
        'jaas_app_id' => env('JAAS_APP_ID'),
        'jaas_key_id' => env('JAAS_KEY_ID'),
        'jaas_private_key_path' => env('JAAS_PRIVATE_KEY_PATH'),
    ],

];
