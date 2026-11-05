<?php

namespace App\Services\Sms\Drivers;

use App\Contracts\Sms\SmsDriver;
use Illuminate\Support\Facades\Log;

class LogDriver implements SmsDriver
{
    public function send(string $phone, string $message): bool
    {
        Log::channel(config('sms.log_channel', 'stack'))
            ->info('📱 [SMS-LOG] رسالة وهمية', [
                'phone'   => $phone,
                'message' => config('sms.log_content', false) ? $message : '[مخفية]',
            ]);

        return true;
    }

    public function name(): string
    {
        return 'log';
    }

    public function isConfigured(): bool
    {
        return true;
    }
}