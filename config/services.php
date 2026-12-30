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


    // Khoá API cho file Excel lấy lô thực tế (/api/excel/*)
    'pm_excel' => [
        'key' => env('PM_EXCEL_API_KEY'),
        // false = tạm cho /exportExcel/Schedual/list_API và /exportExcel/FP/getJsonFPCategory chạy không khoá và ghi log nơi gọi (để tìm file / hệ thống đang dùng)
        'require_key' => (bool) env('EXPORT_API_REQUIRE_KEY', true),
    ],

];
