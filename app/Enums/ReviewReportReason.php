<?php

namespace App\Enums;

enum ReviewReportReason: string
{
    case INAPPROPRIATE_LANGUAGE = 'inappropriate_language';
    case FAKE_REVIEW = 'fake_review';
    case SPAM = 'spam';
    case OFFENSIVE_IMAGES = 'offensive_images';
    case PERSONAL_INFO = 'personal_info';
    case OTHER = 'other';

    public function label(): string
    {
        return match($this) {
            self::INAPPROPRIATE_LANGUAGE => 'لغة غير لائقة',
            self::FAKE_REVIEW => 'مراجعة مزيفة',
            self::SPAM => 'بريد مزعج',
            self::OFFENSIVE_IMAGES => 'صور مسيئة',
            self::PERSONAL_INFO => 'معلومات شخصية',
            self::OTHER => 'أخرى',
        };
    }
}