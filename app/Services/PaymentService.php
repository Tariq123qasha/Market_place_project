<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\PaymentException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Notifications\PaymentSuccessNotification;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\BranchNewOrderNotification;
use App\Services\Gateways\GatewayFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        protected WalletService $walletService,
        protected CommissionEngine $commissionEngine,
        protected SettingsService $settingsService
    ) {}

    // =====================================================================
    // 0) تحديد وضع الدفع
    // =====================================================================
    /**
     * ═══════════════════════════════════════════════════════════════════
     * ✅ تحديد وضع الدفع بناءً على المفتاح
     * ═══════════════════════════════════════════════════════════════════
     *
     * - simulation: بدون API key → محاكاة كاملة
     * - sandbox:    sk_test_xxx  → Moyasar Test API
     * - live:       sk_live_xxx  → Moyasar Live API (دفع حقيقي)
     */
    public function getPaymentMode(PaymentGateway $gateway): string
    {
        $apiKey = $gateway->getDecryptedApiKey();

        // ✅ 1) Simulation (بدون مفتاح حقيقي)
        if (empty($apiKey)
            || strlen($apiKey) < 30
            || str_contains($apiKey, 'placeholder')
            || str_contains($apiKey, 'xxxx')) {
            return 'simulation';
        }

        // ✅ 2) Moyasar Test
        if (str_starts_with($apiKey, 'sk_test_')) {
            return 'sandbox';
        }

        // ✅ 3) Moyasar Live
        if (str_starts_with($apiKey, 'sk_live_')) {
            return 'live';
        }

        // ✅ 4) مفتاح غير معروف → Sandbox للأمان
        return 'sandbox';
    }

    // =====================================================================
    // 1) إنشاء معاملة دفع
    // =====================================================================
    public function createTransaction(Order $order, PaymentGateway $gateway, string $method = 'card'): Transaction
    {
        $supportedCurrencies = $this->settingsService->get('payment', 'supported_currencies', ['SAR']);
        if (!in_array($order->currency, $supportedCurrencies)) {
            throw new PaymentException("العملة {$order->currency} غير مدعومة. العملات المتاحة: " . implode(', ', $supportedCurrencies));
        }

        $existingCompleted = Transaction::where('order_id', $order->id)
            ->where('status', PaymentStatus::COMPLETED->value)
            ->exists();

        if ($existingCompleted) {
            throw new PaymentException('هذا الطلب مدفوع مسبقاً');
        }

        $feeAmount = $gateway->calculateFee($order->grand_total);
        $netAmount = $order->grand_total - $feeAmount;

        return DB::transaction(function () use ($order, $gateway, $method, $feeAmount, $netAmount) {
            $transaction = Transaction::create([
                'transaction_id' => 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                'order_id'       => $order->id,
                'customer_id'    => $order->customer_id,
                'gateway_id'     => $gateway->id,
                'type'           => PaymentType::PAYMENT->value,
                'amount'         => $order->grand_total,
                'currency'       => $order->currency,
                'fee_amount'     => $feeAmount,
                'net_amount'     => $netAmount,
                'status'         => PaymentStatus::PENDING->value,
                'payment_method' => $method,
                'ip_address'     => request()?->ip(),
                'user_agent'     => request()?->userAgent(),
            ]);

            PaymentAttempt::create([
                'transaction_id' => $transaction->id,
                'order_id'       => $order->id,
                'gateway_id'     => $gateway->id,
                'attempt_number' => 1,
                'amount'         => $order->grand_total,
                'currency'       => $order->currency,
                'status'         => 'pending',
                'ip_address'     => request()?->ip(),
            ]);

            return $transaction;
        });
    }

    // =====================================================================
    // 2) معالجة الدفع بالبطاقة (عبر GatewayFactory)
    // =====================================================================
    public function processCardPayment(Transaction $transaction, array $cardData): array
    {
        $gateway = $transaction->gateway;

        if (!$gateway || !$gateway->isActive()) {
            return ['success' => false, 'message' => 'بوابة الدفع غير متاحة'];
        }

        try {
            $gatewayInstance = GatewayFactory::make($gateway);

            Log::info("💳 [PaymentService] Card payment initiated", [
                'transaction_id' => $transaction->transaction_id,
                'gateway'        => $gateway->code,
                'mode'           => $gatewayInstance->getPaymentMode(),
            ]);

            $result = $gatewayInstance->createPayment($transaction, $cardData);

            // ✅ إذا الدفع ناجح بدون 3DS → أكمل
            if (($result['success'] ?? false) && empty($result['requires_3ds'])) {
                $this->completeTransaction($transaction, $result['gateway_response'] ?? null);
                return ['success' => true, 'message' => 'تم الدفع بنجاح'];
            }

            return $result;

        } catch (\Throwable $e) {
            Log::error('Card payment failed', [
                'gateway' => $gateway->code,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return ['success' => false, 'message' => 'حدث خطأ غير متوقع'];
        }
    }

    // =====================================================================
    // 3) الدفع عند الاستلام (COD)
    // =====================================================================
    public function processCodPayment(Order $order): Transaction
    {
        $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);
        if (!$codEnabled) {
            throw new PaymentException('الدفع عند الاستلام غير متاح حالياً');
        }

        $codMinAmount = $this->settingsService->get('payment', 'cod_min_amount', null);
        $codMaxAmount = $this->settingsService->get('payment', 'cod_max_amount', null);

        if ($codMinAmount && $order->grand_total < $codMinAmount) {
            throw new PaymentException("الحد الأدنى للدفع عند الاستلام هو {$codMinAmount} ريال");
        }

        if ($codMaxAmount && $order->grand_total > $codMaxAmount) {
            throw new PaymentException("الحد الأقصى للدفع عند الاستلام هو {$codMaxAmount} ريال");
        }

        $allowedCities = $this->settingsService->get('payment', 'cod_allowed_cities', []);
        $customerCity = $order->shippingAddress?->city ?? $order->shipping_address_snapshot['city'] ?? null;

        if (!empty($allowedCities) && $customerCity && !in_array($customerCity, $allowedCities)) {
            throw new PaymentException("الدفع عند الاستلام غير متاح في مدينتك ({$customerCity})");
        }

        $codFee = $this->settingsService->get('payment', 'cod_fee', 0);
        $totalAmount = $order->grand_total + $codFee;

        $gateway = PaymentGateway::where('code', 'cod')->active()->first();
        if (!$gateway) {
            throw PaymentException::gatewayUnavailable();
        }

        return DB::transaction(function () use ($order, $gateway, $codFee, $totalAmount) {
            $transaction = Transaction::create([
                'transaction_id' => 'COD-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                'order_id'       => $order->id,
                'customer_id'    => $order->customer_id,
                'gateway_id'     => $gateway->id,
                'type'           => PaymentType::PAYMENT->value,
                'amount'         => $totalAmount,
                'currency'       => $order->currency,
                'fee_amount'     => $codFee,
                'net_amount'     => $order->grand_total,
                'status'         => PaymentStatus::PENDING->value,
                'payment_method' => 'cash_on_delivery',
                'ip_address'     => request()?->ip(),
            ]);

            $updateData = [
                'payment_method' => 'cash_on_delivery',
                'payment_status' => 'pending',
                'status'         => 'confirmed',
            ];

            if ($codFee > 0) {
                $updateData['grand_total'] = $order->grand_total + $codFee;
                $updateData['shipping_total'] = $order->shipping_total + $codFee;
            }

            $order->update($updateData);
            $order->subOrders()->update(['status' => 'confirmed']);

            $this->clearCartAfterPayment($order);

            try {
                $order->customer->user->notify(new \App\Notifications\OrderPlacedNotification($order));
            } catch (\Throwable $e) {
                Log::warning("فشل إشعار COD: {$e->getMessage()}");
            }

            return $transaction;
        });
    }

    // =====================================================================
    // 4) الدفع من المحفظة
    // =====================================================================
    public function processWalletPayment(Order $order): Transaction
    {
        // ✅ Idempotency
        $existing = Transaction::where('order_id', $order->id)
            ->where('type', 'payment')
            ->where('payment_method', 'wallet')
            ->where('status', 'completed')
            ->exists();

        if ($existing) {
            throw new PaymentException('هذا الطلب مدفوع مسبقاً');
        }

        // ✅ حالة الطلب
        if (!in_array($order->status, ['pending_payment', 'pending'])) {
            throw new PaymentException("لا يمكن الدفع — حالة الطلب: {$order->status}");
        }

        $customerWallet = $order->customer->user->wallet;

        if (!$customerWallet || !$customerWallet->hasSufficientBalance($order->grand_total)) {
            throw PaymentException::insufficientWalletBalance();
        }

        return DB::transaction(function () use ($order, $customerWallet) {

            // 1) خصم من محفظة العميل
            $this->walletService->debit($customerWallet, $order->grand_total, 'spending', [
                'description'    => "دفع الطلب #{$order->order_number}",
                'reference_type' => 'order',
                'reference_id'   => $order->id,
            ]);

            // 2) Transaction
            $transaction = Transaction::create([
                'transaction_id' => 'WPAY-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                'order_id'       => $order->id,
                'customer_id'    => $order->customer_id,
                'type'           => PaymentType::PAYMENT->value,
                'amount'         => $order->grand_total,
                'currency'       => $order->currency,
                'fee_amount'     => 0,
                'net_amount'     => $order->grand_total,
                'status'         => PaymentStatus::COMPLETED->value,
                'payment_method' => 'wallet',
                'completed_at'   => now(),
                'ip_address'     => request()?->ip(),
            ]);

            // ═══════════════════════════════════════════════════════════
            // ⏭️ CommissionEngine::process — مؤجّل حتى التسليم
            // ═══════════════════════════════════════════════════════════
            Log::info("⏭️ [PaymentService] process مؤجّل حتى التسليم — wallet", [
                'order_id' => $order->id,
            ]);

            // 3) تحديث الطلب
            $order->update([
                'payment_method' => 'wallet',
                'payment_status' => 'paid',
                'status'         => 'confirmed',
            ]);
            $order->subOrders()->update(['status' => 'confirmed']);

            // 4) تفريغ السلة + الإشعارات
            $this->clearCartAfterPayment($order);
            $this->sendPaymentSuccessNotifications($transaction);

            return $transaction;
        });
    }

    // =====================================================================
    // 5) إتمام المعاملة (بطاقة)
    // =====================================================================
    public function completeTransaction(Transaction $transaction, ?array $gatewayData = null): void
    {
        if ($transaction->isCompleted()) return;

        DB::transaction(function () use ($transaction, $gatewayData) {
            $transaction->markAsCompleted($gatewayData);

            $order = $transaction->order;
            if ($order) {
                $order->update([
                    'payment_status' => 'paid',
                    'status'         => 'confirmed',
                ]);
                $order->subOrders()->update(['status' => 'confirmed']);

                // ═══════════════════════════════════════════════════════════
                // ⏭️ CommissionEngine::process — مؤجّل حتى التسليم
                // ═══════════════════════════════════════════════════════════
                // المسؤولية: OrderService::handleDeliveredSubOrder()
                Log::info("⏭️ [PaymentService] process مؤجّل حتى التسليم — card", [
                    'order_id'       => $order->id,
                    'payment_method' => $order->payment_method,
                ]);

                $this->clearCartAfterPayment($order);
                $this->sendPaymentSuccessNotifications($transaction);
            }
        });
    }

    // =====================================================================
    // 6) شحن المحفظة
    // =====================================================================
    public function chargeWallet(Wallet $wallet, float $amount, string $method = 'card'): array
    {
        if ($amount < 50) {
            return ['success' => false, 'message' => 'الحد الأدنى للشحن هو 50 ريال'];
        }

        if ($wallet->status !== 'active') {
            return ['success' => false, 'message' => 'المحفظة غير نشطة'];
        }

        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');
        $supportedCurrencies = $this->settingsService->get('payment', 'supported_currencies', ['SAR']);
        if (!in_array($defaultCurrency, $supportedCurrencies)) {
            return ['success' => false, 'message' => 'العملة غير مدعومة'];
        }

        $gateway = PaymentGateway::where('code', 'moyasar')->active()->first();
        if (!$gateway) {
            return ['success' => false, 'message' => 'بوابة الدفع غير متاحة'];
        }

        try {
            $transaction = Transaction::create([
                'transaction_id' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                'customer_id'    => $wallet->user_id,
                'gateway_id'     => $gateway->id,
                'type'           => 'payment',
                'amount'         => $amount,
                'currency'       => $defaultCurrency,
                'fee_amount'     => 0,
                'net_amount'     => $amount,
                'status'         => 'pending',
                'payment_method' => $method,
                'ip_address'     => request()?->ip(),
            ]);

            $result = $this->processCardPayment($transaction, request()->all());

            if ($result['success']) {
                $this->walletService->credit($wallet, $amount, 'deposit', [
                    'description'        => "شحن محفظة - {$method}",
                    'external_reference' => $transaction->transaction_id,
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('Wallet charge error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ غير متوقع'];
        }
    }

    // =====================================================================
    // 7) معالجة فشل المعاملة
    // =====================================================================
    public function markTransactionAsFailed(Transaction $transaction, ?string $message = null): void
    {
        $transaction->markAsFailed($message);

        if ($transaction->order) {
            app(OrderService::class)->releaseReservedInventory($transaction->order);

            try {
                $transaction->order->customer->user->notify(
                    new PaymentFailedNotification($transaction)
                );
            } catch (\Throwable $e) {
                Log::warning("فشل إشعار فشل الدفع: {$e->getMessage()}");
            }
        }
    }

    // =====================================================================
    // 8) إشعارات نجاح الدفع
    // =====================================================================
    private function sendPaymentSuccessNotifications(Transaction $transaction): void
    {
        $order = $transaction->order;
        if (!$order) return;

        try {
            $order->customer->user->notify(new PaymentSuccessNotification($transaction));
        } catch (\Throwable $e) {
            Log::warning("فشل إشعار العميل: {$e->getMessage()}");
        }

        foreach ($order->subOrders as $subOrder) {
            try {
                $subOrder->branch->user->notify(new BranchNewOrderNotification($subOrder));
            } catch (\Throwable $e) {
                Log::warning("فشل إشعار الفرع: {$e->getMessage()}");
            }
        }
    }

    // =====================================================================
    // 9) تفريغ السلة
    // =====================================================================
    private function clearCartAfterPayment(Order $order): void
    {
        $userId = $order->customer->user_id ?? null;
        if ($userId) {
            $cart = Cart::where('user_id', $userId)->first();
            if ($cart) $cart->clear();
        }
    }

    // =====================================================================
    // 10) ✅ الاسترداد (Refund) — النسخة الاحترافية الكاملة
    // =====================================================================
    public function refund(
        Transaction $originalTransaction,
        ?float $amount = null,
        ?string $reason = null
    ): Transaction {
        Log::warning("🔄 PaymentService::refund START", [
            'original_tx_id'   => $originalTransaction->id,
            'amount'           => $amount,
            'payment_method'   => $originalTransaction->payment_method,
            'customer_id'      => $originalTransaction->customer_id,
        ]);

        $refundAmount = $amount ?? $originalTransaction->amount;

        // 1) التحققات
        if ($refundAmount <= 0) {
            throw new \Exception('المبلغ غير صالح');
        }

        if ($originalTransaction->type !== 'payment') {
            throw new PaymentException('لا يمكن استرداد معاملة غير دفع');
        }

        // 2) Idempotency: هل استُرد مسبقاً؟
        $alreadyRefunded = (float) Transaction::where('original_transaction_id', $originalTransaction->id)
            ->whereIn('type', ['refund', 'partial_refund'])
            ->where('status', 'completed')
            ->sum('amount');

        $remainingAllowed = round($originalTransaction->amount - $alreadyRefunded, 2);

        Log::warning("💰 Refund calculation", [
            'original_amount'   => $originalTransaction->amount,
            'already_refunded'  => $alreadyRefunded,
            'remaining_allowed' => $remainingAllowed,
        ]);

        if ($remainingAllowed <= 0) {
            Log::info("ℹ️ استرداد كامل مسبقاً");
            return Transaction::where('original_transaction_id', $originalTransaction->id)
                ->whereIn('type', ['refund', 'partial_refund'])
                ->latest()
                ->firstOrFail();
        }

        if ($refundAmount > $remainingAllowed) {
            $refundAmount = $remainingAllowed;
        }

        // ═══════════════════════════════════════════════════════════
        // 3) ✅ استرداد البوابة — لكل البوابات المدعومة
        // ═══════════════════════════════════════════════════════════
        $gatewayResponse = null;

        $cardPaymentMethods = ['card', 'moyasar', 'hyperpay', 'tap', 'paytabs'];

        if (in_array($originalTransaction->payment_method, $cardPaymentMethods, true)) {
            try {
                $gatewayResponse = $this->refundThroughGateway(
                    $originalTransaction,
                    $refundAmount,
                    $reason
                );

                Log::info("✅ [Refund] Gateway refund succeeded", [
                    'gateway'        => $originalTransaction->gateway?->code,
                    'payment_method' => $originalTransaction->payment_method,
                    'amount'         => $refundAmount,
                ]);

            } catch (\Throwable $e) {
                Log::error("❌ [Refund] Gateway refund FAILED", [
                    'gateway'        => $originalTransaction->gateway?->code,
                    'payment_method' => $originalTransaction->payment_method,
                    'error'          => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        // 4) إنشاء Transaction الاسترداد
        try {
            $refundTx = DB::transaction(function () use (
                $originalTransaction,
                $refundAmount,
                $reason,
                $gatewayResponse,
                $alreadyRefunded
            ) {
                $isFullRefund = abs(($alreadyRefunded + $refundAmount) - $originalTransaction->amount) < 0.01;

                $refundTx = Transaction::create([
                    'transaction_id'          => 'REF-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                    'order_id'                => $originalTransaction->order_id,
                    'sub_order_id'            => $originalTransaction->sub_order_id,
                    'customer_id'             => $originalTransaction->customer_id,
                    'gateway_id'              => $originalTransaction->gateway_id,
                    'type'                    => $isFullRefund ? 'refund' : 'partial_refund',
                    'amount'                  => $refundAmount,
                    'currency'                => $originalTransaction->currency,
                    'status'                  => 'completed',
                    'payment_method'          => $originalTransaction->payment_method,
                    'refund_reason'           => $reason,
                    'original_transaction_id' => $originalTransaction->id,
                    'gateway_response'        => $gatewayResponse,
                    'completed_at'            => now(),
                    'net_amount'              => $refundAmount,
                    'fee_amount'              => 0,
                    'ip_address'              => request()?->ip(),
                ]);

                $refundedSoFar = $alreadyRefunded + $refundAmount;
                $newStatus = abs($refundedSoFar - $originalTransaction->amount) < 0.01
                    ? 'refunded'
                    : 'partially_refunded';

                $originalTransaction->update(['status' => $newStatus]);

                return $refundTx;
            });

            Log::warning("✅ Refund TX created", [
                'refund_tx_id' => $refundTx->id,
                'amount'       => $refundAmount,
                'type'         => $refundTx->type,
            ]);

        } catch (\Throwable $e) {
            Log::error("❌ Failed to create refund TX", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        // 5) إرجاع الرصيد للمحفظة (wallet فقط)
        if ($originalTransaction->payment_method === 'wallet') {
            try {
                $this->refundToWallet($originalTransaction, $refundAmount, $refundTx);
            } catch (\Throwable $e) {
                Log::error("❌ Failed to credit wallet", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw $e;
            }
        }

        // 6) تحديث payment_status
        if ($refundTx->order_id) {
            try {
                $this->recalculateOrderPaymentStatus($refundTx->order_id);
            } catch (\Throwable $e) {
                Log::warning("⚠️ Failed to recalculate order status: {$e->getMessage()}");
            }
        }

        Log::warning("🎉 PaymentService::refund END", ['refund_tx_id' => $refundTx->id]);

        return $refundTx;
    }

    /**
     * ✅ إعادة حساب Order.payment_status بعد كل استرداد
     */
    protected function recalculateOrderPaymentStatus(int $orderId): void
    {
        $order = Order::find($orderId);
        if (!$order) return;

        $totalPaid = (float) Transaction::where('order_id', $orderId)
            ->where('type', 'payment')
            ->where('status', 'completed')
            ->sum('amount');

        $totalRefunded = (float) Transaction::where('order_id', $orderId)
            ->whereIn('type', ['refund', 'partial_refund'])
            ->where('status', 'completed')
            ->sum('amount');

        $newStatus = match (true) {
            $totalRefunded <= 0           => 'paid',
            $totalRefunded >= $totalPaid  => 'refunded',
            default                       => 'partially_refunded',
        };

        if ($order->payment_status !== $newStatus) {
            $old = $order->payment_status;
            $order->update(['payment_status' => $newStatus]);

            Log::info("💳 Payment status updated", [
                'order_id'       => $orderId,
                'old'            => $old,
                'new'            => $newStatus,
                'total_paid'     => $totalPaid,
                'total_refunded' => $totalRefunded,
            ]);
        }
    }

    /**
     * ✅ إرجاع الرصيد للمحفظة
     */
    protected function refundToWallet(
        Transaction $originalTransaction,
        float $amount,
        Transaction $refundTransaction
    ): void {
        Log::warning("💳 refundToWallet START", [
            'customer_id' => $originalTransaction->customer_id,
            'amount'      => $amount,
        ]);

        $customerId = $originalTransaction->customer_id;
        if (!$customerId) {
            throw new \Exception("لا يوجد customer_id");
        }

        $customer = \App\Models\Customer::find($customerId);
        if (!$customer) {
            throw new \Exception("عميل غير موجود: ID={$customerId}");
        }

        $user = $customer->user;
        if (!$user) {
            throw new \Exception("مستخدم غير موجود للعميل {$customerId}");
        }

        $wallet = $user->wallet;

        if (!$wallet) {
            Log::info("📝 إنشاء محفظة جديدة للعميل {$user->id}");
            $wallet = $this->walletService->createWallet($user);
        }

        $balanceBefore = $wallet->available_balance;

        $this->walletService->credit($wallet, $amount, 'refund', [
            'description'    => 'استرداد مبلغ — ' . ($refundTransaction->refund_reason ?? 'إلغاء طلب'),
            'reference_type' => 'refund',
            'reference_id'   => $refundTransaction->id,
        ]);

        $wallet->refresh();

        Log::warning("✅ تم إرجاع الرصيد", [
            'wallet_id'      => $wallet->id,
            'customer_id'    => $customerId,
            'balance_before' => $balanceBefore,
            'balance_after'  => $wallet->available_balance,
            'amount'         => $amount,
        ]);
    }

    /**
     * ✅ استرداد فعلي عبر بوابة الدفع — يدعم كل البوابات
     */
    protected function refundThroughGateway(
        Transaction $originalTransaction,
        float $amount,
        ?string $reason
    ): ?array {
        $gateway = $originalTransaction->gateway;
        if (!$gateway) {
            throw new PaymentException('بوابة الدفع غير موجودة');
        }

        try {
            $gatewayInstance = GatewayFactory::make($gateway);

            $result = $gatewayInstance->refund($originalTransaction, $amount, $reason);

            if (!($result['success'] ?? false)) {
                throw new PaymentException($result['message'] ?? 'فشل الاسترداد');
            }

            return $result;

        } catch (\Throwable $e) {
            Log::error("Refund failed via {$gateway->code}", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    // =====================================================================
    // 11) Webhook
    // =====================================================================
    public function handleWebhook(string $gatewayCode, array $payload): array
    {
        $gatewayTransactionId = $payload['id'] ?? null;
        if (!$gatewayTransactionId) return ['success' => false, 'message' => 'معرف غير موجود'];

        $transaction = Transaction::where('gateway_transaction_id', $gatewayTransactionId)->first();
        if (!$transaction) return ['success' => false, 'message' => 'معاملة غير موجودة'];
        if ($transaction->isCompleted()) return ['success' => true, 'message' => 'معالجة مسبقاً'];

        $status = $payload['status'] ?? null;
        if (in_array($status, ['paid', 'captured', 'approved', 'successful'])) {
            $this->completeTransaction($transaction, $payload);
            return ['success' => true, 'message' => 'تم تأكيد الدفع'];
        }

        $this->markTransactionAsFailed($transaction, $payload['message'] ?? 'فشل الدفع');
        return ['success' => false, 'message' => 'فشل الدفع'];
    }

    // =====================================================================
    // 12) Helpers
    // =====================================================================
    private function translateGatewayError(?string $message): string
    {
        if (!$message) return 'فشل الدفع';

        return match (true) {
            str_contains($message, 'declined')     => 'تم رفض البطاقة من قبل البنك',
            str_contains($message, 'insufficient') => 'رصيد غير كافٍ',
            str_contains($message, 'invalid_card') => 'رقم البطاقة غير صالح',
            str_contains($message, 'invalid_cvc')  => 'رمز CVC غير صحيح',
            str_contains($message, 'expired')      => 'البطاقة منتهية الصلاحية',
            str_contains($message, '3D')           => 'مطلوب تحقق إضافي (3D Secure)',
            str_contains($message, 'unauthorized') => 'خطأ في مفتاح API',
            default                                => $message,
        };
    }

    private function detectCardBrand(string $cardNumber): ?string
    {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);
        if (empty($cardNumber)) return null;

        return match (true) {
            preg_match('/^4/', $cardNumber) === 1      => 'Visa',
            preg_match('/^5[1-5]/', $cardNumber) === 1 => 'Mastercard',
            preg_match('/^2/', $cardNumber) === 1      => 'Mada',
            default                                     => 'Unknown',
        };
    }
}