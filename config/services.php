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

    // Numara gizli arama (sipariş ekranındaki "Müşteriyi ara").
    // driver: log (test, arama yapmaz). Gerçek sağlayıcı eklenince burada seçilir.
    'calls' => [
        'driver' => env('CALLS_DRIVER', 'log'),
        // Teslimattan sonra kaç dakika daha aranabilir.
        'after_delivery_minutes' => (int) env('CALLS_AFTER_DELIVERY_MINUTES', 60),
    ],

    // Termal yazıcı fişi: kağıt genişliği 80mm ya da 58mm.
    'receipt' => [
        'paper_width' => env('RECEIPT_PAPER_WIDTH', '80mm'),
    ],

];
