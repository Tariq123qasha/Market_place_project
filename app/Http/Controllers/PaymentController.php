<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Services\PaymentService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * البوابات المدعومة في النظام
     */
    protected const SUPPORTED_GATEWAYS = [
        'moyasar',
        'hyperpay',
        'tap',
        'paytabs',
    ];

    public function __construct(
        protected PaymentService $paymentService,
        protected SettingsService $settingsService
    ) {}

    // ═══════════════════════════════════════════════════════════════════
    // 1) عرض صفحة الدفع
    // ═══════════════════════════════════════════════════════════════════
    public function show(Order $order): View|RedirectResponse
    {
        // ✅ الملكية
        if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        // ✅ Idempotency
        if ($order->payment_status === 'paid') {
            return redirect()->route('orders.show', $order)
                ->with('info', 'هذا الطلب مدفوع مسبقاً');
        }

        // ✅ COD
        $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);

        // ✅ البوابات النشطة (بطاقة فقط — بدون COD)
        $cardGateways = PaymentGateway::active()
            ->whereIn('code', self::SUPPORTED_GATEWAYS)
            ->orderBy('position')
            ->get();

        $cardGatewayCodes = $cardGateways->pluck('code')->toArray();

        // ✅ خيارات الدفع المتاحة
        $availablePaymentMethods = [];

        // 1) COD (إن كان مفعّلاً ومتاحاً)
        if ($codEnabled) {
            $codEligibility = $this->checkCodEligibility($order);

            if ($codEligibility['eligible']) {
                $availablePaymentMethods[] = [
                    'code'         => 'cash_on_delivery',
                    'display_name' => 'الدفع عند الاستلام',
                    'description'  => 'ادفع نقداً عند تسليم الطلب',
                    'icon'         => 'fa-money-bill-wave',
                    'badge'        => 'COD',
                    'color'        => 'amber',
                ];
            }
        }

        // 2) بوابات البطاقة (ديناميكية)
        foreach ($cardGateways as $gateway) {
            $mode = $this->paymentService->getPaymentMode($gateway);

            $badge = match ($mode) {
                'simulation' => '🧪 اختبار',
                'sandbox'    => '🧪 تجريبي',
                'live'       => '🚀 حقيقي',
                default      => null,
            };

            $availablePaymentMethods[] = [
                'code'         => $gateway->code,
                'display_name' => $gateway->display_name ?? $gateway->name,
                'description'  => $gateway->description ?? 'ادفع ببطاقتك',
                'icon'         => 'fa-credit-card',
                'badge'        => $badge,
                'color'        => 'indigo',
                'gateway_id'   => $gateway->id,
            ];
        }

        // 3) المحفظة
        $customerWallet = auth()->user()->wallet;

        if ($customerWallet) {
            $hasBalance = $customerWallet->hasSufficientBalance($order->grand_total);

            $availablePaymentMethods[] = [
                'code'         => 'wallet',
                'display_name' => 'المحفظة الإلكترونية',
                'description'  => $hasBalance
                    ? 'الرصيد المتاح: ' . number_format($customerWallet->available_balance, 2) . ' ر.س'
                    : 'رصيد غير كافٍ (' . number_format($customerWallet->available_balance, 2) . ' ر.س)',
                'icon'         => 'fa-wallet',
                'badge'        => $hasBalance ? '⚡ فوري' : null,
                'color'        => 'emerald',
                'disabled'     => !$hasBalance,
            ];
        }

        // ✅ وضع Moyasar (لعرض أزرار الاختبار)
        $moyasarGateway = $cardGateways->firstWhere('code', 'moyasar');
        $paymentMode = $moyasarGateway
            ? $this->paymentService->getPaymentMode($moyasarGateway)
            : 'live';

        return view('payment.index', compact(
            'order',
            'availablePaymentMethods',
            'cardGateways',
            'cardGatewayCodes',
            'codEnabled',
            'paymentMode'
        ));
    }

    // ═══════════════════════════════════════════════════════════════════
    // 2) معالجة الدفع
    // ═══════════════════════════════════════════════════════════════════
    public function process(Request $request, Order $order): RedirectResponse
    {
        // ✅ الملكية
        if ($order->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        // ✅ Idempotency
        if ($order->payment_status === 'paid') {
            return redirect()->route('orders.show', $order)
                ->with('info', 'هذا الطلب مدفوع مسبقاً');
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ طرق الدفع المسموحة (ديناميكية)
        // ═══════════════════════════════════════════════════════════
        $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);

        $activeGatewayCodes = PaymentGateway::active()
            ->whereIn('code', self::SUPPORTED_GATEWAYS)
            ->pluck('code')
            ->toArray();

        $allowedMethods = array_merge(['wallet'], $activeGatewayCodes);

        if ($codEnabled) {
            $allowedMethods[] = 'cash_on_delivery';
        }

        $request->validate([
            'payment_method' => ['required', 'in:' . implode(',', $allowedMethods)],
        ], [
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'payment_method.in'       => 'طريقة الدفع المختارة غير متاحة',
        ]);

        $method = $request->payment_method;

        try {
            // ═══════════════════════════════════════════════════════
            // 💵 الدفع عند الاستلام
            // ═══════════════════════════════════════════════════════
            if ($method === 'cash_on_delivery') {
                return $this->handleCashOnDelivery($order, $codEnabled);
            }

            // ═══════════════════════════════════════════════════════
            // 💼 المحفظة
            // ═══════════════════════════════════════════════════════
            if ($method === 'wallet') {
                return $this->handleWalletPayment($order);
            }

            // ═══════════════════════════════════════════════════════
            // 💳 البطاقة (أي بوابة)
            // ═══════════════════════════════════════════════════════
            if (in_array($method, $activeGatewayCodes, true)) {
                return $this->handleCardPayment($request, $order, $method);
            }

            return back()->with('error', 'طريقة دفع غير صالحة');

        } catch (PaymentException $e) {
            Log::warning('PaymentException during process', [
                'order_id' => $order->id,
                'method'   => $method,
                'error'    => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->only('payment_method'))
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            Log::error('Unexpected payment error', [
                'order_id' => $order->id,
                'method'   => $method,
                'error'    => $e->getMessage(),
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
                'trace'    => $e->getTraceAsString(),
            ]);

            $message = config('app.debug')
                ? 'DEBUG: ' . $e->getMessage()
                : 'حدث خطأ غير متوقع أثناء معالجة الدفع. يرجى المحاولة لاحقاً.';

            return back()
                ->withInput($request->only('payment_method'))
                ->with('error', $message);
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // 3) 💵 COD Handler
    // ═══════════════════════════════════════════════════════════════════
    protected function handleCashOnDelivery(Order $order, bool $codEnabled): RedirectResponse
    {
        if (!$codEnabled) {
            return back()->with('error', 'الدفع عند الاستلام غير متاح حالياً');
        }

        $eligibility = $this->checkCodEligibility($order);

        if (!$eligibility['eligible']) {
            return back()->with('error', $eligibility['reason']);
        }

        $this->paymentService->processCodPayment($order);

        return redirect()->route('payment.success', $order)
            ->with('success', 'تم تأكيد طلبك. ستدفع عند الاستلام.');
    }

    // ═══════════════════════════════════════════════════════════════════
    // 4) 💼 Wallet Handler
    // ═══════════════════════════════════════════════════════════════════
    protected function handleWalletPayment(Order $order): RedirectResponse
    {
        $this->paymentService->processWalletPayment($order);

        return redirect()->route('payment.success', $order)
            ->with('success', 'تم الدفع من المحفظة بنجاح');
    }

    // ═══════════════════════════════════════════════════════════════════
    // 5) 💳 Card Handler
    // ═══════════════════════════════════════════════════════════════════
    protected function handleCardPayment(Request $request, Order $order, string $gatewayCode): RedirectResponse
    {
        // ─── Validation موحد ───
        $validator = Validator::make($request->all(), [
            'card_holder_name' => ['required', 'string', 'max:150'],
            'card_number'      => ['required', 'string', 'min:13', 'max:19'],
            'expiry_month'     => ['required', 'string', 'size:2'],
            'expiry_year'      => ['required', 'string', 'size:2'],
            'cvc'              => ['required', 'string', 'min:3', 'max:4'],
        ], [
            'card_holder_name.required' => 'اسم حامل البطاقة مطلوب',
            'card_number.required'      => 'رقم البطاقة مطلوب',
            'card_number.min'           => 'رقم البطاقة غير صالح',
            'card_number.max'           => 'رقم البطاقة غير صالح',
            'expiry_month.required'     => 'شهر الانتهاء مطلوب',
            'expiry_month.size'         => 'شهر الانتهاء غير صالح',
            'expiry_year.required'      => 'سنة الانتهاء مطلوبة',
            'expiry_year.size'          => 'سنة الانتهاء غير صالحة',
            'cvc.required'              => 'رمز الأمان مطلوب',
            'cvc.min'                   => 'رمز الأمان غير صالح',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // ─── Gateway ───
        $gateway = PaymentGateway::where('code', $gatewayCode)->active()->first();

        if (!$gateway) {
            return back()->with('error', "بوابة {$gatewayCode} غير متاحة حالياً");
        }

        // ─── Create Transaction ───
        $transaction = $this->paymentService->createTransaction($order, $gateway, $gatewayCode);

        // ─── Process ───
        $result = $this->paymentService->processCardPayment($transaction, $request->all());

        return $this->handlePaymentResult($result, $order, $transaction);
    }

    // ═══════════════════════════════════════════════════════════════════
    // 6) ✅ معالجة النتيجة الموحدة
    // ═══════════════════════════════════════════════════════════════════
    protected function handlePaymentResult(array $result, Order $order, Transaction $transaction): RedirectResponse
    {
        // ─── الفشل ───
        if (!($result['success'] ?? false)) {
            Log::info('Payment failed', [
                'order_id'       => $order->id,
                'transaction_id' => $transaction->id,
                'message'        => $result['message'] ?? 'Unknown',
            ]);

            return redirect()->route('payment.failed', $order)
                ->with('error', $result['message'] ?? 'فشل الدفع');
        }

        // ─── 3DS ───
        if (!empty($result['requires_3ds'])) {
            $redirectUrl = $result['redirect_url'] ?? null;

            if (empty($redirectUrl)) {
                Log::warning('3DS required but no redirect URL', [
                    'transaction_id' => $transaction->id,
                ]);
                return redirect()->route('payment.failed', $order)
                    ->with('error', 'فشل التحقق 3D Secure');
            }

            Log::info('🔐 Redirecting to 3DS', [
                'transaction_id' => $transaction->id,
                'order_id'       => $order->id,
            ]);

            return redirect()->away($redirectUrl);
        }

        // ─── نجاح ───
        Log::info('✅ Payment succeeded', [
            'order_id'       => $order->id,
            'transaction_id' => $transaction->id,
        ]);

        return redirect()->route('payment.success', $order)
            ->with('success', 'تم الدفع بنجاح');
    }

    // ═══════════════════════════════════════════════════════════════════
    // 7) ✅ Callback (بعد 3DS)
    // ═══════════════════════════════════════════════════════════════════
    public function callback(Request $request, string $gateway): RedirectResponse
    {
        // ✅ استخراج معرف الدفع من أي بوابة
        $paymentId = $request->query('id')
                  ?? $request->query('payment_id')
                  ?? $request->query('tran_ref')        // PayTabs
                  ?? $request->query('tap_id')           // Tap
                  ?? $request->query('checkoutId')       // HyperPay
                  ?? $request->input('id');

        Log::info('🔔 [PaymentCallback] Received', [
            'gateway'    => $gateway,
            'payment_id' => $paymentId,
            'query'      => $request->query(),
        ]);

        if (!$paymentId) {
            return redirect()->route('orders.index')
                ->with('error', 'لم يتم استلام معرف الدفع');
        }

        $transaction = Transaction::where('gateway_transaction_id', $paymentId)->first();

        if (!$transaction) {
            Log::warning('🔔 [PaymentCallback] Transaction not found', [
                'payment_id' => $paymentId,
                'gateway'    => $gateway,
            ]);
            return redirect()->route('orders.index')
                ->with('error', 'لم يتم العثور على المعاملة');
        }

        // ✅ التحقق من الملكية
        if ($transaction->customer_id !== auth()->user()->customer?->id
            && !auth()->user()->isAdmin()) {
            abort(403);
        }

        // ✅ استعلام عن الحالة
        $result = $this->paymentService->verifyPaymentStatus($transaction);

        if ($result['success']) {
            Log::info('✅ [PaymentCallback] Payment verified', [
                'transaction_id' => $transaction->id,
                'order_id'       => $transaction->order_id,
                'gateway'        => $gateway,
            ]);

            return redirect()->route('payment.success', $transaction->order)
                ->with('success', 'تم الدفع بنجاح');
        }

        Log::warning('❌ [PaymentCallback] Payment failed', [
            'transaction_id' => $transaction->id,
            'gateway'        => $gateway,
            'message'        => $result['message'] ?? 'Unknown',
        ]);

        return redirect()->route('payment.failed', $transaction->order)
            ->with('error', $result['message'] ?? 'فشل التحقق من الدفع');
    }

    // ═══════════════════════════════════════════════════════════════════
    // 8) 🧪 3DS وهمي (للتطوير فقط)
    // ═══════════════════════════════════════════════════════════════════
    public function mock3ds(Transaction $transaction): View|RedirectResponse
    {
        if (!app()->environment(['local', 'testing', 'development'])) {
            abort(404);
        }

        if ($transaction->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        if ($transaction->isCompleted()) {
            return redirect()->route('payment.success', $transaction->order);
        }

        return view('payment.mock-3ds', compact('transaction'));
    }

    // ═══════════════════════════════════════════════════════════════════
    // 9) 🧪 تأكيد 3DS الوهمي (للتطوير فقط)
    // ═══════════════════════════════════════════════════════════════════
    public function mockVerify3ds(Request $request, Transaction $transaction): RedirectResponse
    {
        if (!app()->environment(['local', 'testing', 'development'])) {
            abort(404);
        }

        if ($transaction->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        $action = $request->input('action', 'approve');

        Log::info('🧪 [Mock3DS] Verifying', [
            'transaction_id' => $transaction->id,
            'action'         => $action,
        ]);

        // ─── الموافقة ───
        if ($action === 'approve') {
            $this->paymentService->completeTransaction($transaction, [
                'status'      => 'paid',
                'simulation'  => true,
                'verified_at' => now()->toIso8601String(),
                'action'      => 'approved_by_test_user',
            ]);

            return redirect()->route('payment.success', $transaction->order)
                ->with('success', 'تم الدفع بنجاح (اختبار 3DS)');
        }

        // ─── الرفض ───
        $this->paymentService->markTransactionAsFailed($transaction, 'تم رفض الدفع من 3DS (اختبار)');

        return redirect()->route('payment.failed', $transaction->order)
            ->with('error', 'تم رفض الدفع من صفحة 3DS');
    }

    // ═══════════════════════════════════════════════════════════════════
    // 10) ✅ صفحة نجاح الدفع (مع تمرير $transaction)
    // ═══════════════════════════════════════════════════════════════════
    public function success(Order $order): View|RedirectResponse
    {
        // ✅ الملكية
        if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $order->load(['customer.user', 'subOrders.items', 'subOrders.branch.store']);

        // ✅ أحدث معاملة دفع
        $transaction = Transaction::where('order_id', $order->id)
            ->where('type', 'payment')
            ->latest()
            ->first();

        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');

        return view('payment.success', compact('order', 'transaction', 'defaultCurrency'));
    }

    // ═══════════════════════════════════════════════════════════════════
    // 11) ✅ صفحة فشل الدفع (مع تمرير $transaction) — التعديل الرئيسي
    // ═══════════════════════════════════════════════════════════════════
    public function failed(Order $order): View|RedirectResponse
    {
        // ✅ الملكية
        if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        // ✅ أحدث معاملة دفع (قد تكون pending أو failed)
        $transaction = Transaction::where('order_id', $order->id)
            ->where('type', 'payment')
            ->latest()
            ->first();

        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');

        return view('payment.failed', compact('order', 'transaction', 'defaultCurrency'));
    }

    // ═══════════════════════════════════════════════════════════════════
    // 12) Webhook
    // ═══════════════════════════════════════════════════════════════════
    public function webhook(Request $request, string $gateway): JsonResponse
    {
        Log::info('🔔 [Webhook] Received', [
            'gateway' => $gateway,
            'ip'      => $request->ip(),
        ]);

        try {
            $payload = $request->all();

            // ✅ استخراج التوقيع من أي بوابة
            $signature = $request->header('X-Moyasar-Signature')
                      ?? $request->header('X-Signature')
                      ?? $request->header('X-Webhook-Signature')
                      ?? $request->header('X-Tap-Signature')
                      ?? $request->header('X-PayTabs-Signature');

            $result = $this->paymentService->handleWebhook($gateway, $payload, $signature);

            return response()->json($result);

        } catch (\Throwable $e) {
            Log::error('❌ [Webhook] Failed', [
                'gateway' => $gateway,
                'error'   => $e->getMessage(),
            ]);

            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // ✅ Helper: COD Eligibility
    // ═══════════════════════════════════════════════════════════════════
    protected function checkCodEligibility(Order $order): array
    {
        $codMinAmount = $this->settingsService->get('payment', 'cod_min_amount', null);
        $codMaxAmount = $this->settingsService->get('payment', 'cod_max_amount', null);
        $codAllowedCities = $this->settingsService->get('payment', 'cod_allowed_cities', []);

        if ($codMinAmount && $order->grand_total < $codMinAmount) {
            return [
                'eligible' => false,
                'reason'   => "الحد الأدنى للدفع عند الاستلام هو {$codMinAmount} ريال",
            ];
        }

        if ($codMaxAmount && $order->grand_total > $codMaxAmount) {
            return [
                'eligible' => false,
                'reason'   => "الحد الأقصى للدفع عند الاستلام هو {$codMaxAmount} ريال",
            ];
        }

        if (!empty($codAllowedCities)) {
            $customerCity = $order->shipping_address_snapshot['city']
                         ?? $order->shippingAddress?->city
                         ?? null;

            if ($customerCity && !in_array($customerCity, $codAllowedCities)) {
                return [
                    'eligible' => false,
                    'reason'   => "الدفع عند الاستلام غير متاح في مدينتك ({$customerCity})",
                ];
            }
        }

        return ['eligible' => true, 'reason' => null];
    }
}