<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match($this) {
            self::OPEN => 'مفتوحة',
            self::CLOSED => 'مغلقة',
            self::ARCHIVED => 'مؤرشفة',
        };
    }
}