<?php

namespace App\Exceptions;

use Exception;

class TicketException extends Exception
{
    public static function notFound(): self
    {
        return new self('التذكرة غير موجودة');
    }

    public static function alreadyClosed(): self
    {
        return new self('التذكرة مغلقة ولا يمكن الرد عليها');
    }

    public static function cannotReopen(): self
    {
        return new self('انتهت مهلة إعادة فتح التذكرة (7 أيام فقط)');
    }

    public static function invalidPriority(): self
    {
        return new self('الأولوية العاجلة متاحة فقط للمشرفين وفريق الدعم');
    }

    public static function cannotAssign(): self
    {
        return new self('لا يمكنك تعيين هذه التذكرة');
    }

    public static function attachmentsTooLarge(): self
    {
        return new self('حجم المرفقات يتجاوز الحد المسموح (10MB)');
    }
}