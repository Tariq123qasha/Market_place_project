<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Str;

class VerificationService
{
    public function generateCode(User $user, string $type, string $channel, string $destination): VerificationCode
    {
        VerificationCode::where('user_id', $user->id)
            ->where('type', $type)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = $channel === 'sms' 
            ? (string) random_int(100000, 999999) 
            : Str::random(64);

        $expiresAt = match($type) {
            'password_reset' => now()->addMinutes(30),
            'phone_verification' => now()->addMinutes(10),
            default => now()->addHours(24),
        };

        return VerificationCode::create([
            'user_id' => $user->id,
            'type' => $type,
            'channel' => $channel,
            'destination' => $destination,
            'code' => $channel === 'sms' ? $code : bcrypt($code),
            'token' => $channel === 'email' ? $code : null,
            'expires_at' => $expiresAt,
        ]);
    }

    public function verify(VerificationCode $verificationCode, string $code = null): bool
    {
        if ($verificationCode->isExpired()) {
            throw new \Exception('انتهت صلاحية رمز التحقق');
        }

        if ($verificationCode->isUsed()) {
            throw new \Exception('تم استخدام رمز التحقق مسبقاً');
        }

        if ($verificationCode->channel === 'sms') {
            if ($verificationCode->code !== $code) {
                $verificationCode->incrementAttempts();
                throw new \Exception('رمز التحقق غير صحيح');
            }
        } else {
            if (!hash_equals($verificationCode->code, bcrypt($code ?? ''))) {
                $verificationCode->incrementAttempts();
                throw new \Exception('رابط التحقق غير صالح');
            }
        }

        $verificationCode->markAsUsed();
        return true;
    }

    public function sendEmailVerification(User $user): void
    {
        $code = $this->generateCode($user, 'email_verification', 'email', $user->email);
        
        $user->notify(new \App\Notifications\Auth\EmailVerificationNotification($code->token));
    }

    public function sendPhoneVerification(User $user): void
    {
        $code = $this->generateCode($user, 'phone_verification', 'sms', $user->phone);
        
        // هنا يتم إرسال SMS عبر خدمة مثل Twilio أو غيره
        // SmsService::send($user->phone, "رمز التحقق: {$code->code}");
        
        \Log::info("Phone verification code for {$user->phone}: {$code->code}");
    }

    public function sendPasswordReset(User $user): void
    {
        if ($user->email) {
            $code = $this->generateCode($user, 'password_reset', 'email', $user->email);
            // يرسل عبر البريد
        } elseif ($user->phone) {
            $code = $this->generateCode($user, 'password_reset', 'sms', $user->phone);
            // يرسل عبر SMS
        }
    }

    public function canResendCode(User $user, string $type): bool
    {
        return !VerificationCode::where('user_id', $user->id)
            ->where('type', $type)
            ->where('created_at', '>', now()->subSeconds(60))
            ->exists();
    }
}