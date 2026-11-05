<?php

namespace App\Services\Sms\Drivers;

use App\Contracts\Sms\SmsDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppDriver implements SmsDriver
{
    public function send(string $phone, string $message): bool
    {
        if (!$this->isConfigured()) {
            Log::warning('WhatsApp driver not configured');
            return false;
        }

        $cfg = config('sms.whatsapp');

        // ⚠️ WhatsApp Business API يُلزم استخدام TEMPLATE مُعتمد
        // إذا كان الرمز OTP فقط، استخدم template_name المُعرَّف
        $url = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            $cfg['api_version'],
            $cfg['phone_number_id'],
        );

        // صيغة الرقم بدون +
        $toNumber = ltrim($phone, '+');

        // ═══ استخراج OTP إن وُجد في الرسالة ═══
        preg_match('/(\d{4,8})/', $message, $matches);
        $otpCode = $matches[1] ?? null;

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $toNumber,
            'type'              => 'template',
            'template'          => [
                'name'     => $cfg['template_name'],
                'language' => ['code' => $cfg['template_lang']],
                'components' => [
                    [
                        'type'       => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otpCode ?? $message],
                        ],
                    ],
                    // زر نسخ الرمز (اختياري - حسب الـ template)
                    [
                        'type'    => 'button',
                        'sub_type'=> 'url',
                        'index'   => 0,
                        'parameters' => [
                            ['type' => 'text', 'text' => $otpCode ?? ''],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($cfg['access_token'])
                ->timeout(15)
                ->post($url, $payload);

            if ($response->successful()) {
                Log::info('📱 [WhatsApp] رسالة أُرسلت', [
                    'to'    => $this->maskPhone($phone),
                    'msg_id'=> $response->json('messages.0.id'),
                ]);
                return true;
            }

            Log::error('📱 [WhatsApp] فشل', [
                'to'     => $this->maskPhone($phone),
                'status' => $response->status(),
                'body'   => $response->json(),
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('📱 [WhatsApp] Exception', [
                'to'    => $this->maskPhone($phone),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function name(): string
    {
        return 'whatsapp';
    }

    public function isConfigured(): bool
    {
        return !empty(config('sms.whatsapp.phone_number_id'))
            && !empty(config('sms.whatsapp.access_token'));
    }

    private function maskPhone(string $phone): string
    {
        return substr($phone, 0, 4) . '***' . substr($phone, -3);
    }
}