<?php

namespace App\Enums;

enum MessageType: string
{
    case TEXT = 'text';
    case IMAGE = 'image';
    case FILE = 'file';
    case SYSTEM_NOTIFICATION = 'system_notification';

    public function label(): string
    {
        return match($this) {
            self::TEXT => 'نص',
            self::IMAGE => 'صورة',
            self::FILE => 'ملف',
            self::SYSTEM_NOTIFICATION => 'رسالة نظام',
        };
    }
}