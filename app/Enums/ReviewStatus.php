<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case HIDDEN = 'hidden';
    case FLAGGED = 'flagged';

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'قيد المراجعة',
            self::APPROVED => 'منشور',
            self::REJECTED => 'مرفوض',
            self::HIDDEN => 'مخفي',
            self::FLAGGED => 'مُبلّغ عنه',
        };
    }
}