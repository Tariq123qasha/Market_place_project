<?php

namespace App\Enums;

enum TicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case WAITING_CUSTOMER = 'waiting_customer';
    case WAITING_BRANCH = 'waiting_branch';
    case ESCALATED = 'escalated';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match($this) {
            self::OPEN => 'مفتوحة',
            self::IN_PROGRESS => 'قيد المعالجة',
            self::WAITING_CUSTOMER => 'بانتظار العميل',
            self::WAITING_BRANCH => 'بانتظار الفرع',
            self::ESCALATED => 'مُصعّدة',
            self::RESOLVED => 'تم الحل',
            self::CLOSED => 'مغلقة',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::OPEN => 'bg-blue-100 text-blue-700',
            self::IN_PROGRESS => 'bg-yellow-100 text-yellow-700',
            self::WAITING_CUSTOMER => 'bg-purple-100 text-purple-700',
            self::WAITING_BRANCH => 'bg-orange-100 text-orange-700',
            self::ESCALATED => 'bg-red-100 text-red-700',
            self::RESOLVED => 'bg-green-100 text-green-700',
            self::CLOSED => 'bg-gray-100 text-gray-700',
        };
    }
}