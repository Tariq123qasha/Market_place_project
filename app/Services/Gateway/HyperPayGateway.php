<?php
// app/Services/Gateway/HyperPayGateway.php

namespace App\Services\Gateway;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HyperPayGateway
{
    protected PaymentGateway $gateway;
    protected string $baseUrl;
    protected string $entityId;
    protected string $accessToken;

    public function __construct(PaymentGateway $gateway)
    {
        $this->gateway = $gateway;
        $this->entityId = $gateway->merchant_id ?? '';
        
        // إعداد عنوان API حسب الوضع
        $this->baseUrl = $gateway->is_sandbox
            ? 'https://eu-test.oppwa.com/v1'
            : 'https://eu-prod.oppwa.com/v1';
        
        // الحصول على Access Token
        $this->accessToken = $this->getAccessToken();
    }

    /**
     * الحصول على Access Token
     */
    protected function getAccessToken(): string
    {
        try {
            $response = Http::asForm()->post($this->baseUrl . '/checkouts', [
                'entityId' => $this->entityId,
                'amount' => '1.00',
                'currency' => 'SAR',
                'paymentType' => 'DB',
                'testMode' => $this->gateway->is_sandbox ? 'EXTERNAL' : 'INTERNAL',
            ]);

            if ($response->successful()) {
                return $response->json()['id'] ?? '';
            }

            return '';

        } catch (\Exception $e) {
            Log::error('HyperPay token error', [
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * إنشاء عملية دفع (Checkout)
     */
    public function createCheckout(Transaction $transaction, array $customerData = []): array
    {
        try {
            $response = Http::asForm()->post($this->baseUrl . '/checkouts', [
                'entityId' => $this->entityId,
                'amount' => number_format($transaction->amount, 2, '.', ''),
                'currency' => $transaction->currency,
                'paymentType' => 'DB',
                'merchantTransactionId' => $transaction->transaction_id,
                'customer.email' => $customerData['email'] ?? '',
                'customer.givenName' => $customerData['first_name'] ?? '',
                'customer.surname' => $customerData['last_name'] ?? '',
                'billing.street1' => $customerData['street'] ?? '',
                'billing.city' => $customerData['city'] ?? '',
                'billing.country' => $customerData['country'] ?? 'SA',
                'testMode' => $this->gateway->is_sandbox ? 'EXTERNAL' : 'INTERNAL',
                'notificationUrl' => route('payment.webhook', ['gateway' => 'hyperpay']),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'checkout_id' => $data['id'],
                    'redirect_url' => $this->baseUrl . '/checkouts/' . $data['id'] . '/payment',
                ];
            }

            return [
                'success' => false,
                'message' => $response->json()['result']['description'] ?? 'فشل إنشاء الدفع',
            ];

        } catch (\Exception $e) {
            Log::error('HyperPay checkout error', [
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
    public function getPaymentStatus(string $checkoutId): array
    {
        try {
            $response = Http::get($this->baseUrl . '/checkouts/' . $checkoutId . '/payment', [
                'entityId' => $this->entityId,
            ]);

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
            Log::error('HyperPay status error', [
                'checkout_id' => $checkoutId,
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
    public function refund(string $checkoutId, float $amount = null): array
    {
        try {
            $response = Http::asForm()->post($this->baseUrl . '/payments/' . $checkoutId, [
                'entityId' => $this->entityId,
                'amount' => $amount ? number_format($amount, 2, '.', '') : null,
                'paymentType' => 'RF', // Refund
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => $response->json()['result']['description'] ?? 'فشل الاسترداد',
            ];

        } catch (\Exception $e) {
            Log::error('HyperPay refund error', [
                'checkout_id' => $checkoutId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في الاسترداد',
            ];
        }
    }
}