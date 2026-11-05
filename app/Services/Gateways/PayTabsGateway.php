<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayTabsGateway implements PaymentGatewayInterface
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

    public function createPayment(Transaction $transaction, array $data): array
    {
        if ($this->getPaymentMode() === 'simulation') {
            return $this->simulatePayment($transaction, $data);
        }

        return $this->realPayment($transaction, $data);
    }

    protected function realPayment(Transaction $transaction, array $data): array
    {
        $serverKey = $this->gateway->getDecryptedApiKey();
        $profileId = $this->gateway->getDecryptedApiSecret();

        if (empty($profileId)) {
            return ['success' => false, 'message' => 'Profile ID غير مُعد'];
        }

        $order = $transaction->order;

        $payload = [
            'profile_id'       => (int) $profileId,
            'tran_type'        => 'sale',
            'tran_class'       => 'ecom',
            'cart_id'          => $transaction->transaction_id,
            'cart_description' => 'Order #' . $order->order_number,
            'cart_currency'    => $transaction->currency,
            'cart_amount'      => (float) $transaction->amount,
            'callback'         => route('payment.callback', ['gateway' => 'paytabs']),
            'return'           => route('payment.callback', ['gateway' => 'paytabs']),
            'customer_details' => [
                'name'    => $data['card_holder_name'] ?? 'Customer',
                'email'   => $order->customer->user->email ?? 'customer@example.com',
                'phone'   => '966500000000',
                'street'  => 'Street',
                'city'    => 'Riyadh',
                'state'   => 'Riyadh',
                'country' => 'SA',
                'zip'     => '12345',
            ],
        ];

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => $serverKey,
                'Content-Type'  => 'application/json',
            ])
            ->post('https://secure.paytabs.sa/payment/request', $payload);

        if (!$response->successful()) {
            Log::error('PayTabs payment failed', ['body' => $response->body()]);
            return [
                'success' => false,
                'message' => $response->json()['message'] ?? 'فشل الدفع',
            ];
        }

        $responseData = $response->json();

        $transaction->update([
            'gateway_transaction_id' => $responseData['tran_ref'] ?? null,
            'gateway_response'       => $responseData,
        ]);

        // ✅ PayTabs دائماً يعيد redirect
        if (!empty($responseData['redirect_url'])) {
            return [
                'success'      => true,
                'requires_3ds' => true,
                'redirect_url' => $responseData['redirect_url'],
            ];
        }

        return ['success' => false, 'message' => 'لم يتم استلام رابط الدفع'];
    }

    protected function simulatePayment(Transaction $transaction, array $data): array
    {
        $cardNumber = preg_replace('/\D/', '', $data['card_number'] ?? '');

        if (str_starts_with($cardNumber, '4') || str_starts_with($cardNumber, '5')) {
            $mockId = 'sim_pt_' . uniqid();
            $transaction->update([
                'gateway_transaction_id' => $mockId,
                'card_last_four' => substr($cardNumber, -4),
                'gateway_response' => ['simulation' => true, 'status' => 'A'],
            ]);
            return ['success' => true, 'message' => 'تم الدفع بنجاح (PayTabs محاكاة)'];
        }

        return ['success' => false, 'message' => 'بطاقة مرفوضة'];
    }

    public function refund(Transaction $transaction, float $amount, ?string $reason): array
    {
        $serverKey = $this->gateway->getDecryptedApiKey();
        $tranRef = $transaction->gateway_transaction_id;

        // Simulation
        if ($this->getPaymentMode() === 'simulation' || str_starts_with($tranRef, 'sim_')) {
            return ['success' => true, 'status' => 'refunded', 'simulation' => true];
        }

        $response = Http::withHeaders(['Authorization' => $serverKey])
            ->post('https://secure.paytabs.sa/payment/request', [
                'profile_id'  => (int) $this->gateway->getDecryptedApiSecret(),
                'tran_type'   => 'refund',
                'tran_class'  => 'ecom',
                'tran_ref'    => $tranRef,
                'cart_amount' => (float) $amount,
                'cart_currency' => $transaction->currency,
                'cart_description' => $reason ?? 'Refund',
            ]);

        if ($response->successful()) {
            return ['success' => true, 'status' => 'refunded', 'gateway_response' => $response->json()];
        }

        return ['success' => false, 'message' => 'فشل الاسترداد'];
    }

    public function verifyPayment(string $paymentId): array
    {
        $serverKey = $this->gateway->getDecryptedApiKey();

        $response = Http::withHeaders(['Authorization' => $serverKey])
            ->post('https://secure.paytabs.sa/payment/query', [
                'profile_id' => (int) $this->gateway->getDecryptedApiSecret(),
                'tran_ref'   => $paymentId,
            ]);

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => ($data['payment_result']['response_status'] ?? '') === 'A',
                'data'    => $data,
            ];
        }

        return ['success' => false];
    }
}