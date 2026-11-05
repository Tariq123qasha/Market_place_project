<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver الافتراضي
    |--------------------------------------------------------------------------
    | الخيارات: whatsapp, twilio, log
    */
    'default' => env('SMS_DRIVER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Fallback
    |--------------------------------------------------------------------------
    | إذا فشل الـ driver الأساسي، جرّب الـ fallback
    */
    'fallback' => env('SMS_FALLBACK_DRIVER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Cloud API (Meta)
    |--------------------------------------------------------------------------
    | https://developers.facebook.com/docs/whatsapp/cloud-api
    */
    'whatsapp' => [
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token'    => env('WHATSAPP_ACCESS_TOKEN'),
        'api_version'     => env('WHATSAPP_API_VERSION', 'v21.0'),
        'template_name'   => env('WHATSAPP_OTP_TEMPLATE', 'otp_verification'),
        'template_lang'   => env('WHATSAPP_OTP_LANG', 'ar'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Twilio
    |--------------------------------------------------------------------------
    */
    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token'  => env('TWILIO_AUTH_TOKEN'),
        'from'        => env('TWILIO_FROM_NUMBER'),
    ],

    /*
    |--------------------------------------------------------------------------
    | إعدادات عامة
    |--------------------------------------------------------------------------
    */
    'otp' => [
        'length'    => 6,
        'ttl'       => (int) env('SMS_OTP_TTL', 5),  // دقائق
        'max_tries' => (int) env('SMS_OTP_MAX_TRIES', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */
    'log_channel' => env('SMS_LOG_CHANNEL', 'stack'),
    'log_content' => (bool) env('SMS_LOG_CONTENT', false),  // ⚠️ يظهر الرمز في الـ log
];