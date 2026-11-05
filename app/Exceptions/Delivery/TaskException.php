<?php

namespace App\Exceptions\Delivery;

class TaskException extends DeliveryException
{
    public static function invalidTransition(string $from, string $to): self
    {
        return new self("انتقال غير صالح من [{$from}] إلى [{$to}].");
    }

    public static function alreadyTerminal(string $status): self
    {
        return new self("المهمة في حالة نهائية [{$status}] — لا يمكن التعديل.");
    }

    public static function notAssignedToAgent(): self
    {
        return new self('المهمة ليست مُسندة لهذا المندوب.');
    }

    public static function alreadyHasTask(): self
    {
        return new self('يوجد مهمة نشطة لهذا الطلب بالفعل.');
    }

    public static function cannotCancelDelivered(): self
    {
        return new self('لا يمكن إلغاء مهمة تم تسليمها.');
    }
}