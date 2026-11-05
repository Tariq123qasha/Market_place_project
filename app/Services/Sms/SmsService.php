<?php

namespace App\Services\Sms;

use App\Contracts\Sms\SmsDriver;
use App\Services\Sms\Drivers\LogDriver;
use App\Services\Sms\Drivers\TwilioDriver;
use App\Services\Sms\Drivers\WhatsAppDriver;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /** @var array<string, SmsDriver> */
    protected array $drivers = [];

    /**
     * إرسال رسالة SMS — يجرب الـ default ثم الـ fallback.
     */
    public function send(string $phone, string $message): bool
    {
        $primary  = config('sms.default', 'log');
        $fallback = config('sms.fallback', 'log');

        // 1️⃣ جرّب الـ primary
        $primaryDriver = $this->resolve($primary);

        if ($primaryDriver->isConfigured() && $primaryDriver->send($phone, $message)) {
            return true;
        }

        // 2️⃣ إن فشل، جرّب الـ fallback
        if ($fallback !== $primary) {
            $fallbackDriver = $this->resolve($fallback);

            Log::info('📱 SMS primary failed → trying fallback', [
                'primary'  => $primary,
                'fallback' => $fallback,
            ]);

            if ($fallbackDriver->isConfigured() && $fallbackDriver->send($phone, $message)) {
                return true;
            }
        }

        Log::error('📱 SMS failed — جميع الـ drivers فشلت', [
            'phone'    => substr($phone, 0, 4) . '***',
            'primary'  => $primary,
            'fallback' => $fallback,
        ]);

        return false;
    }

    /**
     * إرسال OTP.
     */
    public function sendOtp(string $phone, string $code, int $ttlMinutes = 5): bool
    {
        $message = "🔐 رمز التحقق الخاص بك:\n"
                 . "{$code}\n\n"
                 . "صالح لمدة {$ttlMinutes} دقائق.\n"
                 . "لا تشارك هذا الرمز مع أي شخص.\n\n"
                 . config('app.name');

        return $this->send($phone, $message);
    }

    /**
     * حلّ الـ driver من اسمه.
     */
    protected function resolve(string $name): SmsDriver
    {
        return $this->drivers[$name] ??= match ($name) {
            'whatsapp' => app(WhatsAppDriver::class),
            'twilio'   => app(TwilioDriver::class),
            'log'      => app(LogDriver::class),
            default    => throw new \InvalidArgumentException("SMS driver [{$name}] غير معروف"),
        };
    }
}