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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
    ],

    'whatsapp' => [
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_GRAPH_API_VERSION', 'v27.0'),
        'otp_template' => env('WHATSAPP_OTP_TEMPLATE'),
        'otp_template_language' => env('WHATSAPP_OTP_TEMPLATE_LANGUAGE', 'id'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

        /*
        | Kode metode pembayaran Midtrans yang boleh tampil pada halaman Snap,
        | dipisahkan koma (contoh: "other_qris,gopay"). Biarkan kosong agar
        | Snap mengikuti metode yang benar-benar aktif pada akun merchant.
        | PANEMU memprioritaskan QRIS.
        */
        /*
        | Acquirer Core API QRIS (POST /v2/charge, payment_type "qris").
        | Default "gopay" sesuai dokumentasi Midtrans. Kosongkan bila acquirer
        | tersebut tidak tersedia pada akun Sandbox Anda.
        */
        'qris_acquirer' => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),

        'enabled_payments' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('MIDTRANS_ENABLED_PAYMENTS', '')),
        ))),
    ],
];
