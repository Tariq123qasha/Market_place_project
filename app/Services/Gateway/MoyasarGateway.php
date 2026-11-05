<?php
// app/Services/Gateway/MoyasarGateway.php

namespace App\Services\Gateway;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MoyasarGateway
{
    protected PaymentGateway $gateway;
    protected string $baseUrl;

    public function __construct(PaymentGateway $gateway)
    {
        $this->gateway = $gateway;
        $this->baseUrl = $gateway->is_sandbox 
            ? 'https://api.moyasar.com/v1' 
            : 'https://api.moyasar.com/v1';
    }

    /**
     * إنشاء عملية دفع
     */
    public function createPayment(Transaction $transaction, array $cardData): array
    {
        try {
            $response = Http::withBasicAuth(
                $this->gateway->getDecryptedApiKey(),
                ''
            )->post($this->baseUrl . '/payments', [
                'amount' => (int) ($transaction->amount * 100), // بالهللة
                'currency' => $transaction->currency,
                'description' => 'دفع الطلب #' . $transaction->order->order_number,
                'source' => [
                    'type' => 'creditcard',
                    'name' => $cardData['card_holder_name'] ?? null,
                    'number' => $cardData['card_number'] ?? null,
                    'cvc' => $cardData['cvc'] ?? null,
                    'month' => $cardData['expiry_month'] ?? null,
                    'year' => $cardData['expiry_year'] ?? null,
                ],
                'callback_url' => route('payment.webhook', ['gateway' => 'moyasar']),
                'metadata' => [
                    'order_id' => $transaction->order_id,
                    'transaction_id' => $transaction->transaction_id,
                ],
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => $response->json()['message'] ?? 'فشل الدفع',
                'errors' => $response->json(),
            ];

        } catch (\Exception $e) {
            Log::error('Moyasar payment error', [
                'transaction_id' => $transaction->transaction_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في الاتصال ببوابة الدفع',
            ];
        }
    }

    /**
     * التحقق من حالة الدفع
     */
    public function getPaymentStatus(string $paymentId): array
    {
        try {
            $response = Http::withBasicAuth(
                $this->gateway->getDecryptedApiKey(),
                ''
            )->get($this->baseUrl . '/payments/' . $paymentId);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => 'تعذر الحصول على حالة الدفع',
            ];

        } catch (\Exception $e) {
            Log::error('Moyasar status check error', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في الاتصال',
            ];
        }
    }

    /**
     * استرداد مبلغ
     */
    public function refund(string $paymentId, float $amount = null): array
    {
        try {
            $payload = [];
            if ($amount) {
                $payload['amount'] = (int) ($amount * 100);
            }

            $response = Http::withBasicAuth(
                $this->gateway->getDecryptedApiKey(),
                ''
            )->post($this->baseUrl . '/payments/' . $paymentId . '/refund', $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => $response->json()['message'] ?? 'فشل الاسترداد',
            ];

        } catch (\Exception $e) {
            Log::error('Moyasar refund error', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في الاسترداد',
            ];
        }
    }

    /**
     * التحقق من توقيع Webhook
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        $secret = $this->gateway->getDecryptedWebhookSecret();

        if (!$secret || empty($secret)) {
            return true; // وضع تطوير
        }

        $computedSignature = hash_hmac('sha256', json_encode($payload), $secret);

        return hash_equals($computedSignature, $signature);
    }
}