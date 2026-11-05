<?php

namespace App\Contracts\Sms;

interface SmsDriver
{
    /**
     * إرسال رسالة SMS.
     *
     * @param  string  $phone    رقم الجوال (بصيغة E.164: +967xxx)
     * @param  string  $message  نص الرسالة
     * @return bool   نجح الإرسال؟
     */
    public function send(string $phone, string $message): bool;

    /**
     * اسم الـ driver.
     */
    public function name(): string;

    /**
     * هل الـ driver مهيَّأ بالكامل؟
     */
    public function isConfigured(): bool;
}