<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HyperPayGateway implements PaymentGatewayInterface
{
    public function __construct(
        protected PaymentGateway $gateway
    ) {}

    public function getPaymentMode(): string
    {
        $apiKey = $this->gateway->getDecryptedApiKey();

        if (empty($apiKey) || strlen($apiKey) < 20 || str_contains($apiKey, 'placeholder')) {
            return 'simulation';
        }

        return $this->gateway->is_sandbox ? 'sandbox' : 'live';
    }

    /**
     * ✅ HyperPay URL
     */
    protected function getBaseUrl(): string
    {
        return $this->getPaymentMode() === 'live'
            ? 'https://eu-prod.oppwa.com'
            : 'https://eu-test.oppwa.com';
    }

    public function createPayment(Transaction $transaction, array $data): array
    {
        if ($this->getPaymentMode() === 'simulation') {
            return $this->simulatePayment($transaction, $data);
        }

        return $this->realPayment($transaction, $data);
    }

    protected function realPayment(Transaction $transaction, array $data): array
    {
        $token = $this->gateway->getDecryptedApiKey();
        $entityId = $this->gateway->getDecryptedApiSecret();

        if (empty($entityId)) {
            return ['success' => false, 'message' => 'Entity ID غير مُعد'];
        }

        // بناء بيانات الدفع
        $paymentData = [
            'entityId'      => $entityId,
            'amount'        => number_format($transaction->amount, 2, '.', ''),
            'currency'      => $transaction->currency,
            'paymentType'   => 'DB', // Debit
            'merchantTransactionId' => $transaction->transaction_id,
        ];

        // ✅ إذا مررنا رقم بطاقة مباشرة (Server-to-Server)
        if (!empty($data['card_number'])) {
            $paymentData['paymentBrand']  = $this->detectBrand($data['card_number']);
            $paymentData['card.number']   = preg_replace('/\s+/', '', $data['card_number']);
            $paymentData['card.holder']   = $data['card_holder_name'] ?? '';
            $paymentData['card.expiryMonth'] = $data['expiry_month'] ?? '';
            $paymentData['card.expiryYear']  = $data['expiry_year'] ?? '';
            $paymentData['card.cvv']      = $data['cvc'] ?? '';
        }

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])
            ->asForm()
            ->post($this->getBaseUrl() . '/v1/payments', $paymentData);

        if (!$response->successful()) {
            Log::error('HyperPay payment failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return [
                'success' => false,
                'message' => $response->json()['result']['description'] ?? 'فشل الدفع',
            ];
        }

        $responseData = $response->json();

        $transaction->update([
            'gateway_transaction_id' => $responseData['id'] ?? null,
            'gateway_response'       => $responseData,
            'card_last_four'         => substr($data['card_number'] ?? '', -4),
        ]);

        // ✅ 3D Secure — HyperPay يرجع redirect
        if (isset($responseData['redirect']['url'])) {
            return [
                'success'      => true,
                'requires_3ds' => true,
                'redirect_url' => $responseData['redirect']['url'],
            ];
        }

        // ✅ نجاح مباشر
        $resultCode = $responseData['result']['code'] ?? '';
        if (str_starts_with($resultCode, '000.000.')) {
            return ['success' => true, 'message' => 'تم الدفع بنجاح'];
        }

        return ['success' => false, 'message' => 'فشل الدفع'];
    }

    protected function detectBrand(string $cardNumber): string
    {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);

        return match (true) {
            str_starts_with($cardNumber, '4')        => 'VISA',
            str_starts_with($cardNumber, '5')        => 'MASTER',
            str_starts_with($cardNumber, '2')        => 'MADA',
            str_starts_with($cardNumber, '3')        => 'AMEX',
            default                                   => 'VISA',
        };
    }

    protected function simulatePayment(Transaction $transaction, array $data): array
    {
        $cardNumber = preg_replace('/\D/', '', $data['card_number'] ?? '');

        if (str_starts_with($cardNumber, '4')) {
            $mockId = 'sim_hp_' . uniqid();
            $transaction->update([
                'gateway_transaction_id' => $mockId,
                'gateway_response'       => ['simulation' => true, 'status' => 'paid'],
                'card_last_four'         => substr($cardNumber, -4),
            ]);
            return ['success' => true, 'message' => 'تم الدفع بنجاح (HyperPay محاكاة)'];
        }

        return ['success' => false, 'message' => 'بطاقة مرفوضة'];
    }

    public function refund(Transaction $transaction, float $amount, ?string $reason): array
    {
        $token = $this->gateway->getDecryptedApiKey();
        $paymentId = $transaction->gateway_transaction_id;

        // Simulation
        if ($this->getPaymentMode() === 'simulation' || str_starts_with($paymentId, 'sim_')) {
            return ['success' => true, 'status' => 'refunded', 'simulation' => true];
        }

        $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])
            ->asForm()
            ->post($this->getBaseUrl() . "/v1/payments/{$paymentId}", [
                'amount'   => number_format($amount, 2, '.', ''),
                'currency' => $transaction->currency,
            ]);

        if ($response->successful()) {
            return ['success' => true, 'status' => 'refunded', 'gateway_response' => $response->json()];
        }

        return ['success' => false, 'message' => 'فشل الاسترداد'];
    }

    public function verifyPayment(string $paymentId): array
    {
        $token = $this->gateway->getDecryptedApiKey();

        $response = Http::withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get($this->getBaseUrl() . "/v1/payments/{$paymentId}");

        if ($response->successful()) {
            $data = $response->json();
            $code = $data['result']['code'] ?? '';
            return [
                'success' => str_starts_with($code, '000.000.'),
                'data'    => $data,
            ];
        }

        return ['success' => false];
    }
}