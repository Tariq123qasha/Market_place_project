<?php

namespace App\Services\Sms\Drivers;

use App\Contracts\Sms\SmsDriver;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class TwilioDriver implements SmsDriver
{
    public function send(string $phone, string $message): bool
    {
        if (!$this->isConfigured()) {
            Log::warning('Twilio driver not configured');
            return false;
        }

        $cfg = config('sms.twilio');

        try {
            $client = new Client($cfg['account_sid'], $cfg['auth_token']);

            $msg = $client->messages->create($phone, [
                'from' => $cfg['from'],
                'body' => $message,
            ]);

            Log::info('📱 [Twilio] رسالة أُرسلت', [
                'to'     => substr($phone, 0, 4) . '***' . substr($phone, -3),
                'sid'    => $msg->sid,
                'status' => $msg->status,
            ]);

            return true;

        } catch (\Throwable $e) {
            Log::error('📱 [Twilio] فشل', [
                'to'    => substr($phone, 0, 4) . '***' . substr($phone, -3),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function name(): string
    {
        return 'twilio';
    }

    public function isConfigured(): bool
    {
        return !empty(config('sms.twilio.account_sid'))
            && !empty(config('sms.twilio.auth_token'))
            && !empty(config('sms.twilio.from'));
    }
}