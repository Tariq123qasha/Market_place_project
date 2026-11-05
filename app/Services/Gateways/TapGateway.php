<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TapGateway implements PaymentGatewayInterface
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
        $secretKey = $this->gateway->getDecryptedApiKey();
        $cardNumber = preg_replace('/\s+/', '', $data['card_number'] ?? '');

        $payload = [
            'amount'   => (float) $transaction->amount,
            'currency' => $transaction->currency,
            'threeDSecure' => true,
            'save_card'    => false,
            'description'  => 'Order #' . ($transaction->order->order_number ?? ''),
            'statement_descriptor' => 'Order Payment',
            'metadata' => [
                'order_id'       => (string) $transaction->order_id,
                'transaction_id' => $transaction->transaction_id,
            ],
            'reference' => [
                'transaction' => $transaction->transaction_id,
                'order'       => (string) $transaction->order_id,
            ],
            'receipt' => ['email' => true, 'sms' => false],
            'customer' => [
                'first_name'   => $data['card_holder_name'] ?? 'Customer',
                'email'        => $transaction->order->customer->user->email ?? 'customer@example.com',
                'phone'        => [
                    'country_code' => '966',
                    'number'       => '500000000',
                ],
            ],
            'source' => [
                'id' => 'src_card', // يدعم جميع البطاقات بما فيها مدى
            ],
            'post' => [
                'url' => route('payment.callback', ['gateway' => 'tap']),
            ],
            'redirect' => [
                'url' => route('payment.callback', ['gateway' => 'tap']),
            ],
        ];

        $response = Http::timeout(30)
            ->withToken($secretKey)
            ->post('https://api.tap.company/v2/charges', $payload);

        if (!$response->successful()) {
            Log::error('Tap payment failed', ['body' => $response->body()]);
            return [
                'success' => false,
                'message' => $response->json()['errors'][0]['description'] ?? 'فشل الدفع',
            ];
        }

        $responseData = $response->json();

        $transaction->update([
            'gateway_transaction_id' => $responseData['id'] ?? null,
            'gateway_response'       => $responseData,
        ]);

        // ✅ 3DS redirect
        if (!empty($responseData['transaction']['url'])) {
            return [
                'success'      => true,
                'requires_3ds' => true,
                'redirect_url' => $responseData['transaction']['url'],
            ];
        }

        // نجاح مباشر
        if (($responseData['status'] ?? '') === 'CAPTURED') {
            return ['success' => true, 'message' => 'تم الدفع بنجاح'];
        }

        return ['success' => false, 'message' => 'فشل الدفع'];
    }

    protected function simulatePayment(Transaction $transaction, array $data): array
    {
        $cardNumber = preg_replace('/\D/', '', $data['card_number'] ?? '');

        if (str_starts_with($cardNumber, '4') || str_starts_with($cardNumber, '5')) {
            $mockId = 'sim_tap_' . uniqid();
            $transaction->update([
                'gateway_transaction_id' => $mockId,
                'card_last_four' => substr($cardNumber, -4),
                'gateway_response' => ['simulation' => true, 'status' => 'CAPTURED'],
            ]);
            return ['success' => true, 'message' => 'تم الدفع بنجاح (Tap محاكاة)'];
        }

        return ['success' => false, 'message' => 'بطاقة مرفوضة'];
    }

    public function refund(Transaction $transaction, float $amount, ?string $reason): array
    {
        $secretKey = $this->gateway->getDecryptedApiKey();
        $chargeId = $transaction->gateway_transaction_id;

        // Simulation
        if ($this->getPaymentMode() === 'simulation' || str_starts_with($chargeId, 'sim_')) {
            return ['success' => true, 'status' => 'refunded', 'simulation' => true];
        }

        $response = Http::withToken($secretKey)
            ->post("https://api.tap.company/v2/refunds", [
                'charge_id'   => $chargeId,
                'amount'      => (float) $amount,
                'currency'    => $transaction->currency,
                'description' => $reason ?? 'Refund',
                'reason'      => 'requested_by_customer',
            ]);

        if ($response->successful()) {
            return ['success' => true, 'status' => 'refunded', 'gateway_response' => $response->json()];
        }

        return ['success' => false, 'message' => 'فشل الاسترداد'];
    }

    public function verifyPayment(string $paymentId): array
    {
        $secretKey = $this->gateway->getDecryptedApiKey();

        $response = Http::withToken($secretKey)
            ->get("https://api.tap.company/v2/charges/{$paymentId}");

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => ($data['status'] ?? '') === 'CAPTURED',
                'data'    => $data,
            ];
        }

        return ['success' => false];
    }
}