<?php

namespace App\Exceptions\Delivery;

class RtoException extends DeliveryException
{
    public static function alreadyInitiated(): self
    {
        return new self('RTO مُفعّل بالفعل لهذه المهمة.');
    }

    public static function notDeliveredByAgent(): self
    {
        return new self('لا يمكن بدء RTO قبل اكتمال المحاولة.');
    }

    public static function cannotCloseWithoutInspection(): self
    {
        return new self('يجب إكمال الفحص قبل إغلاق RTO.');
    }
}