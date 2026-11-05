<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class EmailSettings extends Settings
{
    public string $mail_driver;
    public string $mail_host;
    public int $mail_port;
    public string $mail_username;
    public ?string $mail_password;
    public string $mail_encryption;
    public string $mail_from_name;
    public string $mail_from_address;
    public ?string $mail_logo;
    public ?string $mail_signature;

    public static function group(): string
    {
        return 'email';
    }

    public static function defaults(): array
    {
        return [
            'mail_driver' => 'smtp',
            'mail_host' => 'smtp.mailtrap.io',
            'mail_port' => 587,
            'mail_username' => '',
            'mail_password' => null,
            'mail_encryption' => 'tls',
            'mail_from_name' => 'منصتي',
            'mail_from_address' => 'tariq2038qasha@gmail.com',
            'mail_logo' => null,
            'mail_signature' => 'مع تحيات فريق منصتي',
        ];
    }
}