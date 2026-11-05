<?php

return [
    /*
    |--------------------------------------------------------------------------
    | General Settings (الإعدادات العامة)
    |--------------------------------------------------------------------------
    | هذه القيم الافتراضية ستُستخدم في حال لم تكن هناك قيم محفوظة في قاعدة البيانات
    | (عبر Spatie Settings). لارافيل سيتجاهلها إذا وُجدت قيم في قاعدة البيانات.
    */

    'site_name'               => env('APP_NAME', 'منصتي'),
    'site_slogan'             => env('APP_SLOGAN', 'أفضل منصة للتجارة الإلكترونية'),
    'site_description'        => env('APP_DESCRIPTION', 'منصة تجارة إلكترونية متعددة الفروع'),
    
    // الشعارات والأيقونات
    'site_logo'               => env('APP_LOGO', null),
    'site_logo_dark'          => env('APP_LOGO_DARK', null),
    'site_favicon'            => env('APP_FAVICON', null),

    // معلومات التواصل
    'contact_email'           => env('CONTACT_EMAIL', 'info@platform.com'),
    'contact_phone'           => env('CONTACT_PHONE', '+966500000000'),
    'contact_address'         => env('CONTACT_ADDRESS', 'الرياض، المملكة العربية السعودية'),

    // الإعدادات المحلية (Locale)
    'timezone'                => env('APP_TIMEZONE', 'Asia/Riyadh'),
    'default_language'        => env('APP_LOCALE', 'ar'),
    'default_currency'        => env('APP_CURRENCY', 'SAR'),
    'date_format'             => env('APP_DATE_FORMAT', 'Y-m-d'),

    // وضع الصيانة
    'maintenance_mode'        => env('APP_MAINTENANCE_MODE', false),
    'maintenance_message'     => env('APP_MAINTENANCE_MESSAGE', 'المنصة قيد الصيانة حالياً، سنعود قريباً'),
    'maintenance_allowed_ips' => env('APP_MAINTENANCE_ALLOWED_IPS', null),

    // روابط التواصل الاجتماعي
    'facebook_url'            => env('FACEBOOK_URL', null),
    'twitter_url'             => env('TWITTER_URL', null),
    'instagram_url'           => env('INSTAGRAM_URL', null),
    'whatsapp_number'         => env('WHATSAPP_NUMBER', null),
];