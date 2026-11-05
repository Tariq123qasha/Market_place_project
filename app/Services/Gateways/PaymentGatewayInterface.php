<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;
use App\Models\Transaction;

interface PaymentGatewayInterface
{
    /**
     * معالجة الدفع
     */
    public function createPayment(Transaction $transaction, array $data): array;

    /**
     * الاسترداد
     */
    public function refund(Transaction $transaction, float $amount, ?string $reason): array;

    /**
     * تحديد الوضع (simulation / sandbox / live)
     */
    public function getPaymentMode(): string;

    /**
     * التحقق من حالة دفع (للـ callback)
     */
    public function verifyPayment(string $paymentId): array;
}