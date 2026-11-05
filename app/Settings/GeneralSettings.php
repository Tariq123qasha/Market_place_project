<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;
    public string $site_description;
    public ?string $site_logo;
    public ?string $site_logo_dark;
    public ?string $site_favicon;
    public string $contact_email;
    public string $contact_phone;
    public ?string $contact_address;
    public string $timezone;
    public string $default_language;
    public string $default_currency;
    public string $date_format;
    public bool $maintenance_mode;
    public ?string $maintenance_message;
    public ?string $maintenance_allowed_ips;
    public ?string $facebook_url;
    public ?string $twitter_url;
    public ?string $instagram_url;
    public ?string $whatsapp_number;

    public static function group(): string
    {
        return 'general';
    }

    public static function defaults(): array
    {
        return [
            'site_name' => 'منصتي',
            'site_description' => 'منصة تجارة إلكترونية متعددة الفروع',
            'site_logo' => null,
            'site_logo_dark' => null,
            'site_favicon' => null,
            'contact_email' => 'info@platform.com',
            'contact_phone' => '+966500000000',
            'contact_address' => 'الرياض، المملكة العربية السعودية',
            'timezone' => 'Asia/Riyadh',
            'default_language' => 'ar',
            'default_currency' => 'SAR',
            'date_format' => 'Y-m-d',
            'maintenance_mode' => false,
            'maintenance_message' => 'المنصة قيد الصيانة حالياً، سنعود قريباً',
            'maintenance_allowed_ips' => null,
            'facebook_url' => null,
            'twitter_url' => null,
            'instagram_url' => null,
            'whatsapp_number' => null,
        ];
    }
}