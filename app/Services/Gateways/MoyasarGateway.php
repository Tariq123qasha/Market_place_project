<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MoyasarGateway implements PaymentGatewayInterface
{
    public function __construct(
        protected PaymentGateway $gateway
    ) {}

    public function getPaymentMode(): string
    {
        $apiKey = $this->gateway->getDecryptedApiKey();

        if (empty($apiKey)
            || strlen($apiKey) < 30
            || str_contains($apiKey, 'placeholder')
            || str_contains($apiKey, 'xxxx')) {
            return 'simulation';
        }

        if (str_starts_with($apiKey, 'sk_test_')) return 'sandbox';
        if (str_starts_with($apiKey, 'sk_live_')) return 'live';

        return 'sandbox';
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
        $apiKey = $this->gateway->getDecryptedApiKey();
        $cardNumber = preg_replace('/\s+/', '', $data['card_number'] ?? '');

        $response = Http::timeout(30)
            ->withBasicAuth($apiKey, '')
            ->post('https://api.moyasar.com/v1/payments', [
                'amount'      => (int) ($transaction->amount * 100),
                'currency'    => $transaction->currency,
                'description' => 'دفع الطلب #' . ($transaction->order->order_number ?? 'N/A'),
                'source'      => [
                    'type'   => 'creditcard',
                    'name'   => $data['card_holder_name'] ?? '',
                    'number' => $cardNumber,
                    'cvc'    => $data['cvc'] ?? '',
                    'month'  => $data['expiry_month'] ?? '',
                    'year'   => $data['expiry_year'] ?? '',
                ],
                'callback_url' => route('payment.callback', ['gateway' => 'moyasar']),
                'metadata'     => [
                    'order_id'       => $transaction->order_id,
                    'transaction_id' => $transaction->transaction_id,
                ],
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'message' => $response->json()['message'] ?? 'فشل الدفع',
            ];
        }

        $responseData = $response->json();
        $status = $responseData['status'] ?? null;

        // حفظ التفاصيل
        $transaction->update([
            'gateway_transaction_id' => $responseData['id'] ?? null,
            'gateway_response'       => $responseData,
            'card_last_four'         => substr($cardNumber, -4),
            'card_holder_name'       => $data['card_holder_name'] ?? null,
        ]);

        // 3DS
        if (in_array($status, ['initiated', 'authorized', 'pending'])) {
            return [
                'success'      => true,
                'requires_3ds' => true,
                'redirect_url' => $responseData['source']['transaction_url'] ?? null,
            ];
        }

        // نجاح مباشر
        if ($status === 'paid') {
            return [
                'success' => true,
                'message' => 'تم الدفع بنجاح',
                'gateway_response' => $responseData,
            ];
        }

        return ['success' => false, 'message' => 'فشل الدفع: ' . $status];
    }

    protected function simulatePayment(Transaction $transaction, array $data): array
    {
        $cardNumber = preg_replace('/\D/', '', $data['card_number'] ?? '');

        $testCards = [
            '4111111111111111' => true,
            '4000000000000002' => false,
            '4000000000003220' => '3ds',
        ];

        $result = $testCards[$cardNumber] ?? null;

        // نجاح
        if ($result === true || ($result === null && strlen($cardNumber) >= 15)) {
            $mockId = 'sim_moyasar_' . uniqid();
            $transaction->update([
                'gateway_transaction_id' => $mockId,
                'card_last_four' => substr($cardNumber, -4),
                'gateway_response' => ['simulation' => true, 'id' => $mockId, 'status' => 'paid'],
            ]);
            return ['success' => true, 'message' => 'تم الدفع بنجاح (محاكاة)'];
        }

        // 3DS
        if ($result === '3ds') {
            return [
                'success'      => true,
                'requires_3ds' => true,
                'redirect_url' => route('payment.mock-3ds', $transaction),
            ];
        }

        return ['success' => false, 'message' => 'تم رفض البطاقة'];
    }

    public function refund(Transaction $transaction, float $amount, ?string $reason): array
    {
        $apiKey = $this->gateway->getDecryptedApiKey();
        $paymentId = $transaction->gateway_transaction_id;

        // Simulation
        if ($this->getPaymentMode() === 'simulation' || str_starts_with($paymentId, 'sim_')) {
            return [
                'success' => true,
                'status'  => 'refunded',
                'simulation' => true,
                'amount' => $amount,
            ];
        }

        $response = Http::timeout(30)
            ->withBasicAuth($apiKey, '')
            ->post("https://api.moyasar.com/v1/payments/{$paymentId}/refund", [
                'amount' => (int) ($amount * 100),
            ]);

        if ($response->successful()) {
            return ['success' => true, 'status' => 'refunded', 'gateway_response' => $response->json()];
        }

        return ['success' => false, 'message' => $response->json()['message'] ?? 'فشل الاسترداد'];
    }

    public function verifyPayment(string $paymentId): array
    {
        $apiKey = $this->gateway->getDecryptedApiKey();

        if ($this->getPaymentMode() === 'simulation' || str_starts_with($paymentId, 'sim_')) {
            return ['success' => true, 'status' => 'paid', 'simulation' => true];
        }

        $response = Http::withBasicAuth($apiKey, '')
            ->get("https://api.moyasar.com/v1/payments/{$paymentId}");

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => ($data['status'] ?? '') === 'paid',
                'status'  => $data['status'] ?? 'unknown',
                'data'    => $data,
            ];
        }

        return ['success' => false, 'message' => 'فشل التحقق'];
    }
}