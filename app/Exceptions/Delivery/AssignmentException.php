<?php

namespace App\Exceptions\Delivery;

class AssignmentException extends DeliveryException
{
    public static function noCandidates(): self
    {
        return new self('لا يوجد مندوبون متاحون حالياً.');
    }

    public static function agentBusy(): self
    {
        return new self('المندوب مشغول بمهام أخرى.');
    }

    public static function agentOffline(): self
    {
        return new self('المندوب غير متصل.');
    }

    public static function agentOutsideZone(): self
    {
        return new self('المندوب خارج نطاق التغطية.');
    }

    public static function agentNotInShift(): self
    {
        return new self('المندوب خارج الوردية.');
    }

    public static function agentReachedDailyLimit(): self
    {
        return new self('المندوب وصل الحد اليومي للإسناد الذاتي.');
    }

    public static function agentReachedConcurrentLimit(): self
    {
        return new self('المندوب وصل الحد المتزامن للمهام.');
    }

    public static function taskAlreadyOffered(): self
    {
        return new self('المهمة معروضة على مندوب آخر.');
    }

    public static function lockFailed(): self
    {
        return new self('المهمة قيد المعالجة من مستخدم آخر.');
    }
}