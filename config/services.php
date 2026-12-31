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

    // Headless Chrome for PDF and PNG (CMP-12). Empty: look in the usual places.
    'chrome' => [
        'path' => env('CHROME_PATH'),
    ],

    // WhatsApp (US-090): «log» records the message and sends nothing; «meta» sends it through Meta's Cloud API with the
    // credentials of SET-11. See docs/WHATSAPP-META.md.
    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v27.0'),
        // With «log» every inner screen says «واتساب غير مربوط» on top (Zeina, 31-12-2026). false hides the line; the tests do.
        'notice' => (bool) env('WHATSAPP_NOTICE', true),
    ],

    // Browser notifications (US-003): «log» records the notice and sends nothing, «browser» sends it (docs/SETUP.md step 11). The keys come from
    // `php artisan push:keys`; without them the switch in «حسابي» stays disabled.
    'push' => [
        'driver' => env('PUSH_DRIVER', 'log'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // who sends, for the push services: the address of the site (https), or mailto: of whoever runs it
        'subject' => env('PUSH_SUBJECT', env('APP_URL', 'http://localhost')),
    ],

    // Backups (SET-11, US-013): the mysqldump program; on Windows the full path to mysqldump.exe.
    'backup' => [
        'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),
    ],

];
