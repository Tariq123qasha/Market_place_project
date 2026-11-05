<?php

namespace App\Exceptions\Delivery;

class PodException extends DeliveryException
{
    public static function incomplete(): self
    {
        return new self('إثبات التسليم غير مكتمل.');
    }

    public static function invalidOtp(): self
    {
        return new self('رمز OTP غير صحيح.');
    }

    public static function otpExpired(): self
    {
        return new self('انتهت صلاحية رمز OTP.');
    }

    public static function wrongLocation(float $distanceMeters): self
    {
        $km = round($distanceMeters / 1000, 2);
        return new self("موقع POD بعيد عن عنوان التسليم ({$km} كم).");
    }

    public static function alreadyExists(): self
    {
        return new self('يوجد إثبات تسليم مسجل مسبقاً لهذه المهمة.');
    }
}