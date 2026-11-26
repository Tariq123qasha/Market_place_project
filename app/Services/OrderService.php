<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CommissionTransaction;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Promotion;
use App\Models\SubOrder;
use App\Models\Transaction;
use App\Models\BranchEarning;
use App\Notifications\OrderPlacedNotification;
use App\Models\User;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Notifications\BranchNewOrderNotification;
use App\Services\CommissionEngine;
use App\Services\WalletService;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OrderService
{/**
 * ✅ خريطة الانتقالات المسموحة
 *
 * المبادئ:
 *  - دعم التخطي: من confirmed مباشرة إلى shipped (عند الشحنة السريعة)
 *  - دعم جميع حالات الشحنة
 *  - دعم حالات الطلب الرئيسي والفرعي
 *  - الحالات النهائية بلا انتقالات
 */
protected array $allowedTransitions = [
    // ═══════════════════════════════════════════════════════════
    // ✅ حالات الطلب الفرعي (SubOrder)
    // ═══════════════════════════════════════════════════════════

    // ═══ المرحلة الأولى ═══
    'pending'            => [
        'confirmed',
        'processing',      // ← تخطي مسموح
        'shipped',         // ← تخطي مسموح
        'cancelled',
    ],

    'confirmed'          => [
        'processing',
        'shipped',         // ← ✅ دعم الشحنة السريعة
        'delivered',       // ← ✅ دعم التسليم المباشر
        'cancelled',
    ],

    'processing'         => [
        'shipped',
        'delivered',       // ← ✅ دعم التسليم المباشر
        'cancelled',
    ],

    // ═══ مرحلة الشحن ═══
    'shipped'            => [
        'delivered',
        'returned',        // ← إرجاع بعد التسليم
        'cancelled',       // ← إلغاء استثنائي
    ],

    // ═══ مرحلة ما بعد التسليم ═══
    'delivered'          => [
        'returned',        // ← إرجاع من العميل
    ],

    'returned'           => [
        'refunded',        // ← استرداد
    ],

    // ═══ حالات نهائية ═══
    'cancelled'          => [],
    'refunded'           => [],
    'replaced'           => [],           // ← بديل للاستبدال

    // ═══════════════════════════════════════════════════════════
    // ✅ حالات الطلب الرئيسي (Order)
    // ═══════════════════════════════════════════════════════════

    'pending_payment'    => [
        'confirmed',
        'processing',      // ← تخطي مسموح
        'shipped',         // ← تخطي مسموح
        'cancelled',
    ],

    'paid'               => [
        'confirmed',
        'processing',
        'shipped',
        'cancelled',
    ],

    'confirmed'          => [
        'processing',
        'shipped',
        'delivered',
        'cancelled',
    ],

    'processing'         => [
        'shipped',
        'delivered',
        'cancelled',
    ],

    // ═══ الشحن الجزئي / الكامل ═══
    'partially_shipped'  => [
        'shipped',
        'delivered',
        'cancelled',
    ],

    'shipped'            => [
        'delivered',
        'returned',
        'cancelled',
    ],

    // ═══ التسليم الجزئي / الكامل ═══
    'partially_delivered' => [
        'delivered',
        'returned',
    ],

    'delivered'          => [
        'returned',
    ],

    'returned'           => [
        'refunded',
    ],

    // ═══ الاسترداد ═══
    'partially_refunded' => [
        'refunded',
        'cancelled',
    ],

    'refunded'           => [],
    'cancelled'          => [],
];

    public function __construct(
        protected ShippingCalculator $shippingCalculator,
        protected PromotionEngine $promotionEngine,
        protected CommissionEngine $commissionEngine,
        protected SettingsService $settingsService
    ) {}

    // =====================================================================
    // 1) إنشاء الطلب
    // =====================================================================

  public function createFromCart(Cart $cart, array $data): Order
{
    if ($cart->items->isEmpty()) {
        throw new \Exception('السلة فارغة');
    }

    $this->validateOrderAmount($cart);

    return DB::transaction(function () use ($cart, $data) {
        $customerId = $cart->user->customer?->id;
        if (!$customerId) {
            throw new \Exception('حساب العميل غير موجود. يرجى تسجيل الدخول كعميل.');
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ 1. حلّ عنوان الشحن + التحقق من الإحداثيات
        // ═══════════════════════════════════════════════════════════
        $shippingAddress = $this->resolveShippingAddress($data);

        if (!$shippingAddress->hasCoordinates()) {
            \Log::warning('❌ Order creation blocked: address without coordinates', [
                'customer_id' => $customerId,
                'address_id'  => $shippingAddress->id,
                'city'        => $shippingAddress->city,
                'district'    => $shippingAddress->district,
            ]);

            throw new \DomainException(
                '📍 عنوان الشحن لا يحتوي على موقع جغرافي صحيح. ' .
                'يرجى تحديث العنوان من صفحة العناوين وإعادة المحاولة.'
            );
        }

        // ✅ بناء snapshot كامل يحتوي lat/lng
        $shippingSnapshot = $shippingAddress->toSnapshot();

        \Log::info('✅ Order creation: coordinates resolved', [
            'customer_id'  => $customerId,
            'address_id'   => $shippingAddress->id,
            'coordinates'  => [
                'lat' => $shippingSnapshot['latitude'],
                'lng' => $shippingSnapshot['longitude'],
            ],
            'city'         => $shippingAddress->city,
        ]);

        // ═══════════════════════════════════════════════════════════
        // ✅ 2. عنوان الفوترة (مع snapshot مستقل)
        // ═══════════════════════════════════════════════════════════
        $billingAddressId = $data['billing_address_id'] ?? $data['shipping_address_id'];
        $billingAddress = Address::findOrFail($billingAddressId);

        // ✅ التحقق من ملكية العنوان للعميل
        if ($billingAddress->customer_id !== $customerId) {
            throw new \DomainException('عنوان الفوترة لا يخص هذا العميل');
        }

        $billingSnapshot = $billingAddress->toSnapshot();

        // ═══════════════════════════════════════════════════════════
        // 3. حساب تكاليف الشحن
        // ═══════════════════════════════════════════════════════════
        $branchShippingResults = $this->calculateBranchShipping($cart, $shippingAddress, $data);

        // ═══════════════════════════════════════════════════════════
        // ✅ 4. إنشاء الطلب الرئيسي — مع snapshots كاملة
        // ═══════════════════════════════════════════════════════════
        $order = $this->createMainOrder(
            $cart,
            $data,
            $shippingAddress,
            $billingAddress,
            $shippingSnapshot,   // ✅ جديد — snapshot كامل مع lat/lng
            $billingSnapshot,    // ✅ جديد
        );

        // ═══════════════════════════════════════════════════════════
        // 5. إنشاء الطلبات الفرعية
        // ═══════════════════════════════════════════════════════════
        $this->createSubOrders($cart, $order, $branchShippingResults, $data);

        // ═══════════════════════════════════════════════════════════
        // 6. تحديث الإجماليات
        // ═══════════════════════════════════════════════════════════
        $this->updateOrderTotals($order);

        // ═══════════════════════════════════════════════════════════
        // CommissionEngine::process — مؤجّل حتى التسليم
        // ═══════════════════════════════════════════════════════════
        \Log::info("📋 Order created — commission deferred to delivery", [
            'order_id'       => $order->id,
            'payment_method' => $order->payment_method,
            'coordinates'    => [
                'lat' => $shippingSnapshot['latitude'],
                'lng' => $shippingSnapshot['longitude'],
            ],
        ]);

        // ═══════════════════════════════════════════════════════════
        // 7. استخدام الكوبون
        // ═══════════════════════════════════════════════════════════
        $this->handleCouponUsage($cart, $order);

        // ═══════════════════════════════════════════════════════════
        // 8. حجز المخزون
        // ═══════════════════════════════════════════════════════════
        $this->reserveInventory($order);

        // ═══════════════════════════════════════════════════════════
        // 9. تسجيل الحالة
        // ═══════════════════════════════════════════════════════════
        $this->logOrderStatus(
            $order,
            null,
            'pending_payment',
            'system',
            'تم إنشاء الطلب وحجز المخزون'
        );

        // ═══════════════════════════════════════════════════════════
        // 10. إشعارات
        // ═══════════════════════════════════════════════════════════
        $this->sendOrderNotifications($order);

        // ═══════════════════════════════════════════════════════════
        // ✅ Stage 17 + 18: إنشاء Shipments + DeliveryTasks
        // ═══════════════════════════════════════════════════════════
        try {
            $shippingService = app(\App\Services\ShippingService::class);

            foreach ($order->subOrders as $subOrder) {
                // ✅ تجاوز إذا كانت الشحنة موجودة
                if ($subOrder->shipment) {
                    continue;
                }

                // ✅ تجاوز إذا كان الفرع غير نشط
                if (!$subOrder->branch || $subOrder->branch->status !== 'active') {
                    \Log::warning("SubOrder #{$subOrder->id}: branch not active");
                    continue;
                }

                // ✅ التحقق من وجود snapshot في الطلب
                if (empty($order->shipping_address_snapshot['latitude'])) {
                    \Log::error('❌ Cannot create shipment: missing coordinates in order snapshot', [
                        'order_id'     => $order->id,
                        'sub_order_id' => $subOrder->id,
                    ]);
                    continue;
                }

                $shipment = $shippingService->createShipment(
                    $subOrder,
                    carrierId: null,
                    shippingMethodName: $subOrder->shipping_method ?? 'توصيل قياسي',
                    shippingCost: (float) $subOrder->shipping_total,
                    itemsToShip: [],
                    trackingNumber: null,
                    trackingUrl: null,
                );

                // ✅ ضمان أن الشحنة تحتوي على snapshot مع lat/lng
                if (empty($shipment->shipping_address_snapshot['latitude'])) {
                    $shipment->update([
                        'shipping_address_snapshot' => $order->shipping_address_snapshot,
                    ]);

                    \Log::info('✅ Shipment snapshot patched with coordinates', [
                        'shipment_id' => $shipment->id,
                        'coordinates' => [
                            'lat' => $order->shipping_address_snapshot['latitude'],
                            'lng' => $order->shipping_address_snapshot['longitude'],
                        ],
                    ]);
                }

                \Log::info('✅ Shipment created from order', [
                    'order_id'     => $order->id,
                    'sub_order_id' => $subOrder->id,
                    'shipment_id'  => $shipment->id,
                    'coordinates'  => [
                        'lat' => $shipment->shipping_address_snapshot['latitude'] ?? null,
                        'lng' => $shipment->shipping_address_snapshot['longitude'] ?? null,
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            \Log::error('❌ Failed to create shipments', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);
            // لا نُرمي — الطلب مهم
        }

        return $order->fresh(['subOrders.items', 'items.variant']);
    });
}

    protected function validateOrderAmount(Cart $cart): void
    {
        $minOrder = $this->settingsService->get('store', 'min_order_amount', 0);
        $maxOrder = $this->settingsService->get('store', 'max_order_amount', null);

        if ($minOrder > 0 && $cart->subtotal < $minOrder) {
            throw new \Exception("الحد الأدنى لقيمة الطلب هو {$minOrder} ريال. السلعة الحالية: {$cart->subtotal} ريال");
        }

        if ($maxOrder && $cart->subtotal > $maxOrder) {
            throw new \Exception("الحد الأقصى لقيمة الطلب هو {$maxOrder} ريال. السلعة الحالية: {$cart->subtotal} ريال");
        }
    }

    private function resolveShippingAddress(array $data): Address
    {
        return Address::findOrFail($data['shipping_address_id']);
    }

    private function calculateBranchShipping(Cart $cart, Address $shippingAddress, array $data): array
    {
        $branchShippingResults = $this->shippingCalculator->calculate($cart->items, $shippingAddress);

        foreach ($branchShippingResults as $branchId => $result) {
            if (!$result['available']) {
                throw new \Exception($result['message'] ?? 'الشحن غير متاح لبعض الفروع');
            }
            if (empty($data['shipping_methods'][$branchId])) {
                throw new \Exception('يرجى اختيار طريقة شحن لكل فرع');
            }
            $selectedMethodId = $data['shipping_methods'][$branchId];
            $exists = collect($result['methods'])->pluck('id')->contains($selectedMethodId);
            if (!$exists) {
                throw new \Exception("طريقة الشحن المختارة غير صالحة للفرع {$result['branch_name']}");
            }
        }

        return $branchShippingResults;
    }
public function collectCodForSubOrder(SubOrder $subOrder): void
{
    \Illuminate\Support\Facades\Log::warning("🎬 [COD-DEBUG] ENTERED", [
        'sub_order_id' => $subOrder->id,
        'order_id'     => $subOrder->order_id,
    ]);

    $order = $subOrder->order;

    if (!$order) {
        \Illuminate\Support\Facades\Log::warning("❌ [COD-DEBUG] No order");
        return;
    }

    \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Order check", [
        'payment_method' => $order->payment_method,
    ]);

    if ($order->payment_method !== 'cash_on_delivery') {
        \Illuminate\Support\Facades\Log::warning("❌ [COD-DEBUG] Not COD");
        return;
    }

    // Idempotency
    $existing = \App\Models\Transaction::where('sub_order_id', $subOrder->id)
        ->where('payment_method', 'cash_on_delivery')
        ->where('status', 'completed')
        ->exists();

    \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Idempotency", [
        'existing_transaction' => $existing,
    ]);

    if ($existing) {
        \Illuminate\Support\Facades\Log::warning("⏭️ [COD-DEBUG] Already collected");
        return;
    }

    $amount = (float) $subOrder->grand_total;

    \Illuminate\Support\Facades\Log::warning("💵 [COD-DEBUG] Starting Transaction", [
        'amount' => $amount,
    ]);

    try {
        \Illuminate\Support\Facades\DB::transaction(function () use ($subOrder, $order, $amount) {

            // 1) COD Transaction
            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Creating COD Transaction");

            $gateway = \App\Models\PaymentGateway::where('code', 'cod')->first();
            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Gateway", ['gateway_id' => $gateway?->id]);

            \App\Models\Transaction::create([
                'transaction_id'  => 'COD-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
                'order_id'        => $order->id,
                'sub_order_id'    => $subOrder->id,
                'customer_id'     => $order->customer_id,
                'gateway_id'      => $gateway?->id,
                'type'            => 'payment',
                'amount'          => $amount,
                'currency'        => $order->currency,
                'fee_amount'      => 0,
                'net_amount'      => $amount,
                'status'          => 'completed',
                'payment_method'  => 'cash_on_delivery',
                'completed_at'    => now(),
                'gateway_message' => "تحصيل COD - {$subOrder->sub_order_number}",
                'ip_address'      => request()?->ip(),
            ]);

            \Illuminate\Support\Facades\Log::warning("✅ [COD-DEBUG] Transaction created");

            // 2) Commission + Earning
            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Checking CommissionTransaction");

 
            // 3) Check Earning
            $earning = \App\Models\BranchEarning::where('sub_order_id', $subOrder->id)->first();

            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DEBUG] Earning after processing", [
                'earning_id'     => $earning?->id,
                'earning_status' => $earning?->status,
                'is_cod'         => $earning?->is_cod,
                'wallet_credited' => $earning?->wallet_credited,
            ]);

            if (!$earning) {
                \Illuminate\Support\Facades\Log::error("❌ [COD-DEBUG] Earning STILL missing — aborting");
                return;
            }

            // 4) is_cod
            if (!$earning->is_cod) {
                $earning->update(['is_cod' => true]);
                \Illuminate\Support\Facades\Log::warning("✅ [COD-DEBUG] is_cod set");
            }

            // 5) Credit + Release
            $walletService = app(\App\Services\WalletService::class);

            if (!$earning->wallet_credited) {
                \Illuminate\Support\Facades\Log::warning("🚀 [COD-DEBUG] Calling creditBranchEarning");
                $walletService->creditBranchEarning($earning);
                $earning->refresh();
                \Illuminate\Support\Facades\Log::warning("✅ [COD-DEBUG] credited", [
                    'wallet_credited' => $earning->wallet_credited,
                ]);
            }

            if ($earning->status === 'pending') {
                \Illuminate\Support\Facades\Log::warning("🚀 [COD-DEBUG] Calling releaseBranchEarning");
                $walletService->releaseBranchEarning($earning);
                \Illuminate\Support\Facades\Log::warning("✅ [COD-DEBUG] released");
            }

            \Illuminate\Support\Facades\Log::warning("🎉 [COD-DEBUG] COMPLETE");
        });

    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error("💥 [COD-DEBUG] FATAL", [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    }
} private function createMainOrder(
    Cart $cart,
    array $data,
    Address $shippingAddress,
    Address $billingAddress
): Order {
    $paymentTimeoutMinutes = $this->settingsService->get('store', 'payment_timeout_minutes', 30);

    // ═══════════════════════════════════════════════════════════
    // ✅ 1. التحقق من الإحداثيات (قبل بناء snapshot)
    // ═══════════════════════════════════════════════════════════
    if (!$shippingAddress->hasCoordinates()) {
        \Log::warning('❌ Order creation blocked: shipping address without coordinates', [
            'customer_id' => $cart->user->customer->id,
            'address_id'  => $shippingAddress->id,
            'city'        => $shippingAddress->city,
            'district'    => $shippingAddress->district,
        ]);

        throw new \DomainException(
            '📍 عنوان الشحن لا يحتوي على موقع جغرافي صحيح. ' .
            'يرجى تحديث العنوان من صفحة العناوين وإعادة المحاولة.'
        );
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 2. التحقق من ملكية عنوان الفوترة
    // ═══════════════════════════════════════════════════════════
    $customerId = $cart->user->customer->id;

    if ((int) $billingAddress->customer_id !== (int) $customerId) {
        throw new \DomainException('عنوان الفوترة لا يخص هذا العميل');
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 3. بناء snapshots نظيفة (فقط الحقول الضرورية)
    // ═══════════════════════════════════════════════════════════
    $shippingSnapshot = $shippingAddress->toSnapshot();
    $billingSnapshot  = $billingAddress->toSnapshot();

    // ═══════════════════════════════════════════════════════════
    // ✅ 4. Logging للتحقق
    // ═══════════════════════════════════════════════════════════
    \Log::info('✅ createMainOrder: snapshots prepared', [
        'customer_id'  => $customerId,
        'shipping' => [
            'address_id'  => $shippingAddress->id,
            'coordinates' => [
                'lat' => $shippingSnapshot['latitude'],
                'lng' => $shippingSnapshot['longitude'],
            ],
            'city' => $shippingSnapshot['city'],
        ],
        'billing' => [
            'address_id' => $billingAddress->id,
            'has_coords' => !empty($billingSnapshot['latitude']),
        ],
    ]);

    // ═══════════════════════════════════════════════════════════
    // 5. إنشاء الطلب
    // ═══════════════════════════════════════════════════════════
    return Order::create([
        'order_number'              => $this->generateOrderNumber(),
        'customer_id'               => $customerId,

        // ═══ عناوين (علاقات) ═══
        'shipping_address_id'       => $shippingAddress->id,
        'billing_address_id'        => $billingAddress->id,

        // ═══ Snapshots نظيفة (مع lat/lng) ✅ ═══
        'shipping_address_snapshot' => $shippingSnapshot,
        'billing_address_snapshot'  => $billingSnapshot,

        // ═══ الإجماليات ═══
        'subtotal'                  => $cart->subtotal,
        'shipping_total'            => 0,
        'tax_total'                 => 0,
        'discount_total'            => $cart->discount_total,
        'grand_total'               => 0,
        'currency'                  => $cart->currency,
        'coupon_code'               => $cart->applied_coupon_code,

        // ═══ الدفع ═══
        'payment_method'            => $data['payment_method'] ?? 'cash_on_delivery',
        'payment_status'            => 'pending',
        'status'                    => 'pending_payment',

        // ═══ الملاحظات والتوقيت ═══
        'customer_notes'            => $data['notes'] ?? null,
        'payment_timeout_at'        => now()->addMinutes($paymentTimeoutMinutes),

        // ═══ Metadata ═══
        'ip_address'                => request()?->ip(),
        'user_agent'                => request()?->userAgent(),
    ]);
}

    private function createSubOrders(Cart $cart, Order $order, array $branchShippingResults, array $data): void
    {
        $branchGroups = $cart->items->groupBy('branch_id');

        foreach ($branchGroups as $branchId => $items) {
            $shippingCost = $this->resolveShippingCost($branchShippingResults, $branchId, $data);
            $branchSubtotal = $items->sum('total_price');
            $branchDiscount = $this->distributeDiscount($cart, $branchSubtotal);
            $branchTaxAfterDiscount = $this->calculateTaxAfterDiscount($items, $branchDiscount, $branchSubtotal);

            $subOrder = $this->createSubOrderRecord($order, $branchId, $items, $shippingCost, $branchDiscount, $branchTaxAfterDiscount);

            $this->createOrderItems($subOrder, $items, $branchDiscount, $branchSubtotal);
        }
    }

    private function resolveShippingCost(array $branchShippingResults, int $branchId, array $data): float
    {
        $branchResult = $branchShippingResults[$branchId];
        $selectedMethodId = $data['shipping_methods'][$branchId];

        $method = collect($branchResult['methods'])->firstWhere('id', $selectedMethodId);
        if (!$method) {
            throw new \Exception("طريقة الشحن المختارة غير صالحة للفرع {$branchResult['branch_name']}");
        }

        return $method['cost'];
    }

    private function distributeDiscount(Cart $cart, float $branchSubtotal): float
    {
        if ($cart->subtotal <= 0 || $cart->discount_total <= 0) {
            return 0;
        }
        return round(($cart->discount_total * $branchSubtotal) / $cart->subtotal, 2);
    }

    private function calculateTaxAfterDiscount($items, float $branchDiscount, float $branchSubtotal): float
    {
        $taxEnabled = $this->settingsService->get('tax', 'tax_enabled', true);
        if (!$taxEnabled) {
            return 0;
        }

        $branchTax = $items->sum('tax_amount');
        if ($branchSubtotal <= 0) {
            return 0;
        }

        $discountRatio = $branchDiscount / $branchSubtotal;
        return round($branchTax * (1 - $discountRatio), 2);
    }

    /**
     * ✅ إنشاء SubOrder — تُملأ قيم العمولة بواسطة CommissionEngine لاحقاً
     */
    private function createSubOrderRecord(Order $order, int $branchId, $items, float $shippingCost, float $branchDiscount, float $branchTax): SubOrder
    {
        $branch = $items->first()->branch;
        $subtotal = $items->sum('total_price');

        return SubOrder::create([
            'order_id'          => $order->id,
            'sub_order_number'  => $this->generateSubOrderNumber($order->id, $branchId),
            'branch_id'         => $branchId,
            'store_id'          => $branch->store->id,
            'subtotal'          => $subtotal,
            'tax_total'         => $branchTax,
            'discount_total'    => $branchDiscount,
            'shipping_total'    => $shippingCost,
            'grand_total'       => $subtotal + $branchTax + $shippingCost - $branchDiscount,
            // ✅ تُملأ لاحقاً بواسطة CommissionEngine::process
            'commission_rate'   => 0,
            'commission_amount' => 0,
            'branch_earning'    => 0,
            'status'            => 'pending',
        ]);
    }

    private function createOrderItems(SubOrder $subOrder, $items, float $branchDiscount, float $branchSubtotal): void
    {
        foreach ($items as $item) {
            $variantId = $this->determineVariantId($item);

            $itemDiscount = $branchSubtotal > 0
                ? round(($branchDiscount * $item->total_price) / $branchSubtotal, 2)
                : 0;

            $lineTotal = ($item->unit_price * $item->quantity) + $item->tax_amount - $itemDiscount;

            OrderItem::create([
                'sub_order_id'     => $subOrder->id,
                'order_id'         => $subOrder->order_id,
                'product_id'       => $item->product_id,
                'variant_id'       => $variantId,
                'product_name'     => $item->product_name,
                'product_sku'      => $item->sku,
                'product_image'    => $item->product_image,
                'variant_details'  => $item->variant_details,
                'unit_price'       => $item->unit_price,
                'compare_at_price' => $item->compare_at_price,
                'quantity'         => $item->quantity,
                'total_price'      => $item->unit_price * $item->quantity,
                'tax_rate'         => $item->tax_rate,
                'tax_amount'       => $item->tax_amount,
                'discount_amount'  => $itemDiscount,
                'discount_type'    => $itemDiscount > 0 ? 'coupon' : 'none',
                'line_total'       => $lineTotal,
                'status'           => 'pending',
            ]);
        }
    }

    private function determineVariantId($item): ?int
    {
        $variantId = $item->variant_id;
        if (!$variantId && $item->product) {
            $variant = $item->product->variants()->where('is_active', true)->first();
            $variantId = $variant?->id;
        }
        return $variantId;
    }

    private function updateOrderTotals(Order $order): void
    {
        $subOrders = SubOrder::where('order_id', $order->id)->get();  // ✅ طازج من DB
        $totalShipping = $subOrders->sum('shipping_total');
        $totalTax = $subOrders->sum('tax_total');

        $order->update([
            'shipping_total' => $totalShipping,
            'tax_total'      => $totalTax,
            'grand_total'    => $order->subtotal + $totalTax + $totalShipping - $order->discount_total,
        ]);
    }

    private function handleCouponUsage(Cart $cart, Order $order): void
    {
        if (!$cart->applied_coupon_code) {
            return;
        }

        $promotion = Promotion::where('code', $cart->applied_coupon_code)->first();
        if ($promotion) {
            $customer = $cart->user?->customer;
            $this->promotionEngine->recordUsage(
                $promotion,
                $cart,
                $order->id,
                $cart->discount_total,
                $customer
            );
        }
    }

   private function reserveInventory(Order $order): void
{
    $order->load('items.variant');

    foreach ($order->items as $item) {
        $variant = $item->variant;
        if (!$variant && $item->product) {
            $variant = $item->product->variants()->where('is_active', true)->first();
        }

        if (!$variant) {
            Log::warning("تخطي حجز المخزون: {$item->product_name}");
            continue;
        }

        // ✅ المتاح = quantity - reserved_quantity
        $available = (int) $variant->quantity - (int) $variant->reserved_quantity;

        if ($available < $item->quantity) {
            throw new \Exception("الكمية غير متوفرة للمنتج: {$item->product_name}. المتاح: {$available}");
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ الصحيح: زيادة reserved_quantity فقط
        //    - variants.quantity لا يتغير
        //    - inventory.quantity لا يتغير
        // ═══════════════════════════════════════════════════════════
        $variant->increment('reserved_quantity', $item->quantity);

        // ✅ أيضًا: زيادة reserved_quantity في inventory
        $inventory = $variant->inventory()->first();
        if ($inventory) {
            $inventory->increment('reserved_quantity', $item->quantity);

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'reserve',
                'quantity'        => $item->quantity,
                'quantity_before' => (int) $variant->quantity,      // ✅ الصحيح
                'quantity_after'  => (int) $variant->quantity,      // ✅ لا تغيير
                'reference_type'  => 'order',
                'reference_id'    => $order->id,
                'notes'           => "حجز مؤقت لأمر {$order->order_number}",
                'performed_by'    => auth()->id(),
            ]);
        }
    }
}

    private function logOrderStatus(Order $order, ?string $oldStatus, string $newStatus, string $changerType, ?string $comment = null): void
    {
        OrderStatusHistory::create([
            'order_id'     => $order->id,
            'old_status'   => $oldStatus,
            'new_status'   => $newStatus,
            'changer_type' => $changerType,
            'comment'      => $comment,
            'ip_address'   => request()?->ip(),
        ]);
    }

    private function sendOrderNotifications(Order $order): void
    {
        try {
            if (class_exists(OrderPlacedNotification::class)) {
                $order->customer->user->notify(new OrderPlacedNotification($order));
            }
        } catch (\Throwable $e) {
            Log::warning("فشل إشعار العميل: {$e->getMessage()}");
        }

        foreach ($order->subOrders as $subOrder) {
            try {
                if (class_exists(BranchNewOrderNotification::class)) {
                    $subOrder->branch->user->notify(new BranchNewOrderNotification($subOrder));
                }
            } catch (\Throwable $e) {
                Log::warning("فشل إشعار الفرع: {$e->getMessage()}");
            }
        }
    }

    // =====================================================================
    // 2) إدارة المخزون
    // =====================================================================

   /**
 * ✅ تثبيت المخزون (خصم نهائي)
 *
 * يدعم:
 *  - Order كامل (بدون SubOrder)
 *  - SubOrder محدد (مع تمرير المعامل الثاني)
 *
 * يُستخدم:
 *  - عند تحديث حالة الشحنة (من ShippingService)
 *  - عند تحديث حالة SubOrder إلى shipped/delivered (من OrderService)
 *  - عند التسليم المباشر (COD)
 *
 * @param Order         $order
 * @param SubOrder|null $onlyFor  تقييد العمل بعناصر SubOrder فقط
 */
public function finalizeInventory(Order $order, ?SubOrder $onlyFor = null): void
{
    if ($onlyFor) {
        $items = $onlyFor->items()->with('variant.inventory')->get();
    } else {
        $order->load('items.variant.inventory');
        $items = $order->items;
    }

    foreach ($items as $item) {
        $variant = $item->variant;

        if (!$variant && $item->product) {
            $variant = $item->product->variants()->where('is_active', true)->first();
        }

        if (!$variant) {
            Log::warning("finalizeInventory: no variant for item {$item->id}");
            continue;
        }

        $reservedQty = (int) $variant->reserved_quantity;

        if ($reservedQty <= 0) {
            Log::warning("finalizeInventory: no reservation to finalize", [
                'variant_id' => $variant->id,
                'item_id'    => $item->id,
            ]);
            continue;
        }

        $deductQty = min($reservedQty, $item->quantity);

        // ═══════════════════════════════════════════════════════════
        // ✅ الصحيح: خصم فعلي من quantity + reserved في الجدولين
        // ═══════════════════════════════════════════════════════════
// ═══════════════════════════════════════════════════════════
// ✅ المرجع الموحد: variant.quantity (المخزون الكلي للمنتج)
// ═══════════════════════════════════════════════════════════
$variantQuantityBefore = (int) $variant->quantity;   // قبل أي تعديل

// (أ) product_variants
$variant->decrement('quantity', $deductQty);
$variant->decrement('reserved_quantity', $deductQty);
$variant->update(['last_stock_out_at' => now()]);
$variant->refresh();

// (ب) inventory
$inventory = $variant->inventory()->first();
if ($inventory) {
    $inventory->decrement('quantity', $deductQty);
    $inventory->decrement('reserved_quantity', $deductQty);
    $inventory->update(['last_stock_out_at' => now()]);

    InventoryTransaction::create([
        'inventory_id'    => $inventory->id,
        'type'            => 'stock_out',
        'quantity'        => $deductQty,
        'quantity_before' => $variantQuantityBefore,             // ✅ variant
        'quantity_after'  => (int) $variant->quantity,           // ✅ variant
        'reference_type'  => $onlyFor ? 'sub_order' : 'order',
        'reference_id'    => $onlyFor?->id ?? $order->id,
        'notes'           => "خصم نهائي — " . ($onlyFor?->sub_order_number ?? $order->order_number),
        'performed_by'    => auth()->id(),
    ]);
}

Log::info("✅ finalizeInventory", [
    'variant_id'      => $variant->id,
    'quantity_before' => $variantQuantityBefore,
    'quantity_after'  => (int) $variant->quantity,
    'reserved_before' => $reservedQty,
]);
    }
}

 public function releaseReservedInventory(Order $order): void
{
    if (!$order) return;

    $order->load('items.variant');

    foreach ($order->items as $item) {
        $variant = $item->variant;
        if (!$variant && $item->product) {
            $variant = $item->product->variants()->where('is_active', true)->first();
        }
        if (!$variant) continue;

        $variantQuantity = (int) $variant->quantity;
        $reservedQty = (int) $variant->reserved_quantity;
        $releaseQty = min($reservedQty, $item->quantity);

        if ($releaseQty <= 0) continue;

        // ═══════════════════════════════════════════════════════════
        // ✅ الصحيح: خصم reserved فقط (لا نزيد quantity)
        // ═══════════════════════════════════════════════════════════

        // (أ) product_variants
        $variant->decrement('reserved_quantity', $releaseQty);

        // (ب) inventory
        $inventory = $variant->inventory()->first();
        if ($inventory) {
            $inventory->decrement('reserved_quantity', $releaseQty);

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'release',
                'quantity'        => $releaseQty,
                'quantity_before' => $variantQuantity,
                'quantity_after'  => $variantQuantity,        // ← ✅ لا تغيير
                'reference_type'  => 'order',
                'reference_id'    => $order->id,
                'notes'           => "تحرير حجز لأمر {$order->order_number}",
                'performed_by'    => auth()->id(),
            ]);
        }
    }
}

    /**
     * ✅ تحرير مخزون طلب فرعي واحد
     */
 protected function releaseSubOrderInventory(SubOrder $subOrder): void
{
    $subOrder->load('items.variant.inventory');

    foreach ($subOrder->items as $item) {
        $variant = $item->variant;
        if (!$variant) continue;

        $releaseQty = min((int) $variant->reserved_quantity, $item->quantity);
        if ($releaseQty <= 0) continue;

        // ✅ reserved فقط — لا نلمس quantity
        $variant->decrement('reserved_quantity', $releaseQty);

        $inventory = $variant->inventory()->first();
        if ($inventory) {
            $inventory->decrement('reserved_quantity', $releaseQty);

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'release',
                'quantity'        => $releaseQty,
                'quantity_before' => (int) $variant->quantity,
                'quantity_after'  => (int) $variant->quantity,   // ← لا تغيير
                'reference_type'  => 'sub_order',
                'reference_id'    => $subOrder->id,
                'notes'           => "تحرير حجز — إلغاء فرعي {$subOrder->sub_order_number}",
            ]);
        }
    }
}

    // =====================================================================
    // 3) إدارة حالات الطلب
    // =====================================================================

    /**
     * ✅ تحديث حالة الطلب الفرعي
     *
     * - إذا كانت 'cancelled' → استخدم handleBranchCancellation (كامل مع عكس العمولة والاسترداد)
     * - غير ذلك → منطق عادي
     */
/**
 * ✅ تحديث حالة الطلب الفرعي
 *
 * يدعم:
 * - confirmed / processing / shipped / delivered
 * - cancelled → يستدعي handleBranchCancellation الكامل
 * - delivered → تحرير الأرباح + تحصيل COD (إن كان الطلب COD)
 *
 * تحصيل COD:
 * - يستخدم collectCodForOrder (بدون الحاجة لشحنة)
 * - يعمل حتى لو حُدّثت الحالة يدوياً من Branch Panel
 */
public function updateSubOrderStatus(
    SubOrder $subOrder,
    string $newStatus,
    ?string $comment = null,
    bool $skipInventory = false  // ✅ جديد — تخطي المخزون
): SubOrder {
    $oldStatus = $subOrder->status;

    \Illuminate\Support\Facades\Log::warning("🚨 OrderService::updateSubOrderStatus", [
        'sub_order_id'   => $subOrder->id,
        'old_status'     => $oldStatus,
        'new_status'     => $newStatus,
        'skip_inventory' => $skipInventory,
    ]);

    // ═══════════════════════════════════════════════════════════
    // 1) الإلغاء
    // ═══════════════════════════════════════════════════════════
    if ($newStatus === 'cancelled') {
        $this->handleBranchCancellation($subOrder, $comment ?? 'إلغاء');
        return $subOrder->fresh();
    }

    // ═══════════════════════════════════════════════════════════
    // 2) لا تغيير
    // ═══════════════════════════════════════════════════════════
    if ($oldStatus === $newStatus) return $subOrder;

    // ═══════════════════════════════════════════════════════════
    // 3) State Machine
    // ═══════════════════════════════════════════════════════════
    if (!$this->canTransition($oldStatus, $newStatus)) {
        throw new \Exception("لا يمكن الانتقال من {$oldStatus} إلى {$newStatus}");
    }

    // ═══════════════════════════════════════════════════════════
    // 4) Transaction: الحالة + (اختياري) المخزون + History
    // ═══════════════════════════════════════════════════════════
    DB::transaction(function () use ($subOrder, $oldStatus, $newStatus, $comment, $skipInventory) {

        // ─────────────────────────────────────────────
        // 4.1) تحديث الحالة
        // ─────────────────────────────────────────────
   // ─────────────────────────────────────────────
// 4.1) تحديث حالة الطلب الفرعي
// ─────────────────────────────────────────────

$subOrder->update(['status' => $newStatus]);

match ($newStatus) {
    'confirmed'  => $subOrder->update(['confirmed_at' => now()]),
    'processing' => $subOrder->update(['processing_at' => now()]),
    'shipped'    => $subOrder->update(['shipped_at' => now()]),
    'delivered'  => $subOrder->update(['delivered_at' => now()]),
    default      => null,
};

// ─────────────────────────────────────────────
// 4.1.1) تحديث عناصر الطلب عند التسليم
// ─────────────────────────────────────────────

if ($newStatus === 'delivered') {

    $updatedItems = $subOrder->items()
        ->whereIn('status', [
            'pending',
            'confirmed',
            'processing',
            'shipped',
        ])
        ->update([
            'status'     => 'delivered',
            'updated_at' => now(),
        ]);

    \Illuminate\Support\Facades\Log::info(
        '✅ تم تحديث حالات عناصر الطلب عند التسليم',
        [
            'sub_order_id'  => $subOrder->id,
            'updated_items' => $updatedItems,
        ]
    );
}

        // ─────────────────────────────────────────────
        // 4.2) المخزون — مع فحص $skipInventory
        // ─────────────────────────────────────────────
        if ($skipInventory) {
            \Illuminate\Support\Facades\Log::info("⏭️ [OrderService] تخطي المخزون (تم في الشحنة)", [
                'sub_order_id' => $subOrder->id,
                'new_status'   => $newStatus,
            ]);
        } elseif (in_array($newStatus, ['shipped', 'delivered'])) {
            try {
                $this->finalizeInventory($subOrder->order, $subOrder);

                \Illuminate\Support\Facades\Log::warning("✅ [OrderService] تم تثبيت المخزون", [
                    'sub_order_id' => $subOrder->id,
                    'new_status'   => $newStatus,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("❌ [OrderService] فشل تثبيت المخزون", [
                    'sub_order_id' => $subOrder->id,
                    'error'        => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        // ─────────────────────────────────────────────
        // 4.3) History — مع منع التكرار
        // ─────────────────────────────────────────────
        try {
            $recentExists = OrderStatusHistory::where('sub_order_id', $subOrder->id)
                ->where('old_status', $oldStatus)
                ->where('new_status', $newStatus)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->exists();

            if ($recentExists) {
                \Illuminate\Support\Facades\Log::info("⏭️ [History] تخطي — مسجّل مسبقاً", [
                    'sub_order_id' => $subOrder->id,
                ]);
            } else {
                $history = OrderStatusHistory::create([
                    'sub_order_id' => $subOrder->id,
                    'old_status'   => $oldStatus,
                    'new_status'   => $newStatus,
                    'changed_by'   => auth()->id(),
                    'changer_type' => $this->resolveChangerTypeForHistory(auth()->user()),
                    'comment'      => $comment,
                    'ip_address'   => request()?->ip(),
                ]);

                \Illuminate\Support\Facades\Log::warning("✅ [History] مسجّل", [
                    'history_id'   => $history->id,
                    'sub_order_id' => $subOrder->id,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("❌ [History] فشل", [
                'error' => $e->getMessage(),
            ]);
        }
    });

    // ═══════════════════════════════════════════════════════════
    // 5) العمليات الخارجية
    // ═══════════════════════════════════════════════════════════

    // 5.1) إشعار العميل
    try {
        $customer = $subOrder->order?->customer?->user;
        if ($customer && class_exists(OrderStatusUpdatedNotification::class)) {
            $customer->notify(new OrderStatusUpdatedNotification($subOrder->fresh(), $newStatus));
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning("Notify failed: {$e->getMessage()}");
    }

    // 5.2) إعادة حساب حالة الطلب الرئيسي
    try {
        $this->forceRecalculateOrderStatus($subOrder->order->fresh());
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error("Recalc failed: {$e->getMessage()}");
    }

    // 5.3) 🎯 التسليم — تحرير الأرباح + COD
    if ($newStatus === 'delivered') {
        $this->handleDeliveredSubOrder($subOrder);
    }

    \Illuminate\Support\Facades\Log::warning("✅ OrderService::updateSubOrderStatus END", [
        'sub_order_id'  => $subOrder->id,
        'final_status'  => $subOrder->fresh()->status,
    ]);

    return $subOrder->fresh();
}
/**
 * ✅ تحديد changer_type المتوافق مع الـ enum.
 * القيم المسموحة: 'system' | 'admin' | 'customer' | 'agent'
 */
protected function resolveChangerTypeForHistory(?User $user): string
{
    if (!$user) return 'system';

    if ($user->isAdmin()) return 'admin';
    if ($user->isSupportAgent()) return 'system';
    if ($user->isDeliveryAgent()) return 'agent';
    if ($user->isBranch()) return 'agent';   // ← 'branch' غير مسموح → نستخدم 'agent'
    if ($user->isCustomer()) return 'customer';

    return 'system';
}
/**
 * ✅ معالجة التسليم لكل طرق الدفع
 *
 * التدفق الموحد:
 *  1) استدعاء CommissionEngine::process() → إنشاء CT + Earning
 *  2) معالجة إضافية حسب طريقة الدفع:
 *     - COD:    تحصيل فعلي + recalc
 *     - Wallet: تحرير الأرباح
 *     - Card:   لا شيء إضافي (تسجيل معلوماتي فقط)
 */
protected function handleDeliveredSubOrder(SubOrder $subOrder): void
{
    $order = $subOrder->order?->fresh();

    if (!$order) return;

    \Illuminate\Support\Facades\Log::warning("🎯 handleDeliveredSubOrder START", [
        'sub_order_id'   => $subOrder->id,
        'payment_method' => $order->payment_method,
    ]);

    // ═══════════════════════════════════════════════════════════
    // 1) ✅ CommissionEngine::process() — لجميع طرق الدفع
    // ═══════════════════════════════════════════════════════════
    try {
        $existingCT = \App\Models\CommissionTransaction::where('sub_order_id', $subOrder->id)->exists();

        if (!$existingCT) {
            $this->commissionEngine->process($subOrder);

            \Illuminate\Support\Facades\Log::warning("✅ CommissionEngine::process بعد التسليم", [
                'sub_order_id'   => $subOrder->id,
                'payment_method' => $order->payment_method,
            ]);
        } else {
            \Illuminate\Support\Facades\Log::info("⏭️ CT موجود — تخطي process()", [
                'sub_order_id' => $subOrder->id,
            ]);
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error("❌ فشل process() عند التسليم", [
            'sub_order_id' => $subOrder->id,
            'error'        => $e->getMessage(),
            'trace'        => $e->getTraceAsString(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    // 2) معالجة إضافية حسب طريقة الدفع
    // ═══════════════════════════════════════════════════════════
    $paymentMethod = $order->payment_method;

    // ═══ COD: تحصيل فعلي ═══
    if ($paymentMethod === 'cash_on_delivery') {
        try {
            $this->collectCodForSubOrder($subOrder);
            \Illuminate\Support\Facades\Log::warning("✅ COD collected", [
                'sub_order_id' => $subOrder->id,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("COD collection failed: {$e->getMessage()}", [
                'sub_order_id' => $subOrder->id,
            ]);
        }

        $this->recalculateOrderPaymentStatus($order->fresh());
        return;
    }
// ═══════════════════════════════════════════════════════════════
// ✅ جديد: معالجة branch_earnings (لجميع طرق الدفع)
// ═══════════════════════════════════════════════════════════════
$this->handleBranchEarningOnDelivery($subOrder, $paymentMethod);
    // ═══ Wallet: تحرير الأرباح ═══
    if ($paymentMethod === 'wallet') {
        try {
            $earning = \App\Models\BranchEarning::where('sub_order_id', $subOrder->id)
                ->where('status', 'pending')
                ->first();

            if ($earning) {
                $holdingDays = (int) $this->settingsService->get('branch', 'earning_holding_days', 0);

                if ($holdingDays > 0) {
                    $earning->update([
                        'holding_period_ends_at' => now()->addDays($holdingDays),
                    ]);

                    \Illuminate\Support\Facades\Log::warning("⏸️ Wallet earning — holding period set", [
                        'sub_order_id' => $subOrder->id,
                        'days'         => $holdingDays,
                    ]);
                } else {
                    app(\App\Services\WalletService::class)->releaseBranchEarning($earning);

                    \Illuminate\Support\Facades\Log::warning("✅ Wallet earning released", [
                        'sub_order_id' => $subOrder->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Wallet release failed: {$e->getMessage()}", [
                'sub_order_id' => $subOrder->id,
            ]);
        }
        return;
    }

    // ═══ Card: لا شيء إضافي (تسجيل معلوماتي فقط) ═══
    $isCard = in_array($paymentMethod, [
        'card', 'moyasar', 'hyperpay', 'tap', 'paytabs',
    ], true);

    if ($isCard) {
        \Illuminate\Support\Facades\Log::warning("💳 Card delivered — Earning مسجَّل (معلوماتي)", [
            'sub_order_id'   => $subOrder->id,
            'payment_method' => $paymentMethod,
        ]);
        return;
    }

    \Illuminate\Support\Facades\Log::info("ℹ️ طرق دفع أخرى — لا معالجة إضافية", [
        'sub_order_id'   => $subOrder->id,
        'payment_method' => $paymentMethod,
    ]);
}private function canTransition(string $from, string $to): bool
    {
        return in_array($to, $this->allowedTransitions[$from] ?? []);
    }
/**
 * ✅ معالجة أرباح الفرع عند التسليم.
 *
 * المنطق:
 *  - COD: تحرير فوري (المندوب حصّل النقد)
 *  - Wallet: حسب إعداد holding_period_days
 *  - Card: حسب إعداد holding_period_days
 */
protected function handleBranchEarningOnDelivery(SubOrder $subOrder, string $paymentMethod): void
{
    try {
        $earning = \App\Models\BranchEarning::where('sub_order_id', $subOrder->id)
            ->where('status', 'pending')
            ->first();

        if (!$earning) {
            \Log::warning('handleBranchEarning: لا يوجد earning', [
                'sub_order_id'   => $subOrder->id,
                'payment_method' => $paymentMethod,
            ]);
            return;
        }

        $holdingDays = (int) $this->settingsService->get('branch', 'earning_holding_days', 7);

        // ═══ COD: تحرير فوري ═══
        if ($paymentMethod === 'cash_on_delivery') {
            app(\App\Services\WalletService::class)->releaseBranchEarning($earning);

            \Log::info('✅ COD earning released immediately', [
                'sub_order_id' => $subOrder->id,
                'earning_id'   => $earning->id,
                'amount'       => $earning->earning_amount,
            ]);
            return;
        }

        // ═══ Wallet / Card: حسب holding period ═══
        if ($holdingDays > 0) {
            $earning->update([
                'status'                 => 'holding',
                'holding_period_ends_at' => now()->addDays($holdingDays),
            ]);

            \Log::info('⏸️ Earning set to holding', [
                'sub_order_id' => $subOrder->id,
                'days'         => $holdingDays,
                'release_at'   => $earning->holding_period_ends_at,
            ]);
        } else {
            app(\App\Services\WalletService::class)->releaseBranchEarning($earning);

            \Log::info('✅ Earning released immediately', [
                'sub_order_id' => $subOrder->id,
            ]);
        }
    } catch (\Throwable $e) {
        \Log::error('❌ handleBranchEarning failed', [
            'sub_order_id'   => $subOrder->id,
            'payment_method' => $paymentMethod,
            'error'          => $e->getMessage(),
            'trace'          => $e->getTraceAsString(),
        ]);
    }
}
    /**
     * ✅ إعادة حساب حالة الطلب الرئيسي — يجلب طازجاً من DB
     *
     * ⚠️ مهم: يستخدم SubOrder::where('order_id', ...) بدل $order->subOrders
     *         لتجنب استخدام cache الـ relation القديم
     */
   /**
 * ✅ إعادة حساب حالة الطلب الرئيسي — يقرأ من DB مباشرة (بدون cache)
 */
/**
 * ✅ إعادة حساب حالة الطلب الرئيسي بناءً على حالات الطلبات الفرعية
 *
 * القواعد الكاملة:
 *  ─────────────────────────────────────────────────
 *  1) كل الطلبات ملغاة            → cancelled
 *  2) كل الطلبات مستردة           → refunded
 *  3) كل الطلبات مرتجعة           → returned
 *  4) كل النشطة مستلمة            → delivered
 *  5) بعض المستلمة (جزئي)          → partially_delivered
 *  6) كل النشطة مشحونة أو مستلمة   → shipped
 *  7) بعض المشحونة (جزئي)          → partially_shipped
 *  8) كل النشطة قيد التجهيز        → processing
 *  9) بعض قيد التجهيز              → processing
 * 10) كل النشطة مؤكدة             → confirmed
 * 11) بعض المؤكدة                 → confirmed
 * 12) كل النشطة معلقة             → يبقى pending_payment
 */
public function forceRecalculateOrderStatus(Order $order): void
{
    if (!$order) return;

    // ✅ جلب طازج من DB
    $subOrders = SubOrder::where('order_id', $order->id)->get(['id', 'status']);

    if ($subOrders->isEmpty()) {
        return;
    }

    // ✅ عدّ الحالات
    $countByStatus = [];
    foreach ($subOrders as $s) {
        $countByStatus[$s->status] = ($countByStatus[$s->status] ?? 0) + 1;
    }

    $countOf = fn(string $status): int => (int) ($countByStatus[$status] ?? 0);
    $total = $subOrders->count();

    $cancelled  = $countOf('cancelled');
    $refunded   = $countOf('refunded');
    $returned   = $countOf('returned');
    $delivered  = $countOf('delivered');
    $shipped    = $countOf('shipped');
    $processing = $countOf('processing');
    $confirmed  = $countOf('confirmed');
    $pending    = $countOf('pending');

    // ✅ الطلبات النشطة (غير الملغاة/المستردة)
    $activeTotal = $total - $cancelled - $refunded;

    // ============================================================
    // الحالات النهائية
    // ============================================================

    // 1) كل الطلبات ملغاة
    if ($cancelled === $total) {
        $this->applyOrderStatus($order, 'cancelled', "كل الطلبات ملغاة ({$total})");
        return;
    }

    // 2) كل الطلبات مستردة
    if ($refunded === $total) {
        $this->applyOrderStatus($order, 'refunded', "كل الطلبات مستردة ({$total})");
        return;
    }

    // 3) كل الطلبات مرتجعة
    if ($returned === $total) {
        $this->applyOrderStatus($order, 'returned', "كل الطلبات مرتجعة ({$total})");
        return;
    }

    // ============================================================
    // لا يوجد طلبات نشطة
    // ============================================================
    if ($activeTotal <= 0) {
        // مزيج من cancelled/refunded/returned
        if ($cancelled > 0) {
            $this->applyOrderStatus($order, 'cancelled', "لا يوجد طلبات نشطة");
        } elseif ($returned > 0) {
            $this->applyOrderStatus($order, 'returned', "لا يوجد طلبات نشطة");
        } else {
            $this->applyOrderStatus($order, 'refunded', "لا يوجد طلبات نشطة");
        }
        return;
    }

    // ============================================================
    // التسليم (Delivered / Partially Delivered)
    // ============================================================

    // 4) كل النشطة مستلمة
    if ($delivered === $activeTotal) {
        $this->applyOrderStatus($order, 'delivered',
            "تم تسليم كل الطلبات ({$delivered}/{$activeTotal})");
        return;
    }

    // 5) بعض المستلمة (جزئي)
    if ($delivered > 0 && $delivered < $activeTotal) {
        $this->applyOrderStatus($order, 'partially_delivered',
            "تم تسليم {$delivered} من {$activeTotal}");
        return;
    }

    // ============================================================
    // الشحن (Shipped / Partially Shipped)
    // ============================================================

    $shippedOrDelivered = $shipped + $delivered;

    // 6) كل النشطة مشحونة أو مستلمة
    if ($shippedOrDelivered === $activeTotal) {
        $this->applyOrderStatus($order, 'shipped',
            "كل الطلبات مشحونة ({$shippedOrDelivered}/{$activeTotal})");
        return;
    }

    // 7) بعض المشحونة (جزئي)
    if ($shipped > 0) {
        $this->applyOrderStatus($order, 'partially_shipped',
            "تم شحن {$shipped} من {$activeTotal}");
        return;
    }

    // ============================================================
    // التجهيز (Processing)
    // ============================================================

    // 8/9) قيد التجهيز
    if ($processing > 0) {
        $this->applyOrderStatus($order, 'processing',
            "قيد التجهيز ({$processing}/{$activeTotal})");
        return;
    }

    // ============================================================
    // التأكيد (Confirmed)
    // ============================================================

    // 10/11) مؤكدة
    if ($confirmed > 0) {
        $this->applyOrderStatus($order, 'confirmed',
            "مؤكدة ({$confirmed}/{$activeTotal})");
        return;
    }

    // 12) كل النشطة معلقة → اترك الحالة
    // (pending_payment)
}

/**
 * ✅ تحديث حالة الطلب الرئيسي مع تسجيل تاريخي وحماية من التكرار
 */
protected function applyOrderStatus(Order $order, string $newStatus, string $comment = ''): void
{
    // ✅ لا تغيير → لا نسجل
    if ($order->status === $newStatus) {
        return;
    }

    // ✅ تحقق: هل الحالة الجديدة صالحة؟
    $validOrderStatuses = [
        'pending_payment', 'pending', 'confirmed', 'processing',
        'partially_shipped', 'shipped',
        'partially_delivered', 'delivered',
        'cancelled', 'returned', 'refunded',
        'partially_refunded',
    ];

    if (!in_array($newStatus, $validOrderStatuses)) {
        Log::warning("⚠️ حالة طلب غير صالحة: {$newStatus}");
        return;
    }

    $oldStatus = $order->status;

    $order->update(['status' => $newStatus]);

    // ✅ تسجيل التغيير
    try {
        OrderStatusHistory::create([
            'order_id'     => $order->id,
            'old_status'   => $oldStatus,
            'new_status'   => $newStatus,
            'changed_by'   => auth()->id(),
           'changer_type' => $this->resolveChangerTypeForHistory(auth()->user()),
            'comment'      => $comment ?: 'تحديث تلقائي بناءً على حالات الطلبات الفرعية',
            'ip_address'   => request()?->ip(),
        ]);
    } catch (\Throwable $e) {
        Log::warning("فشل تسجيل OrderStatusHistory: {$e->getMessage()}");
    }

    Log::info("🔄 تحديث حالة الطلب الرئيسي", [
        'order_id'   => $order->id,
        'order_number' => $order->order_number,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'comment'    => $comment,
    ]);
}

    /**
     * ✅ تحرير أرباح الفرع عند تسليم الطلب الفرعي
     */
    private function releaseEarningsForSubOrder(SubOrder $subOrder): void
    {
        $earning = BranchEarning::where('sub_order_id', $subOrder->id)
            ->where('status', 'pending')
            ->first();

        if (!$earning) return;

        $holdingDays = (int) $this->settingsService->get('branch', 'earning_holding_days', 7);

        if ($holdingDays > 0) {
            $earning->update([
                'holding_period_ends_at' => now()->addDays($holdingDays),
            ]);
            return;
        }

        app(WalletService::class)->releaseEarnings($earning);
    }

    // =====================================================================
    // 4) إلغاء الطلب الكامل
    // =====================================================================

    /**
     * ✅ إلغاء الطلب الرئيسي من العميل
     *
     * الخطوات:
     * 1) تحرير المخزون
     * 2) إلغاء كل الطلبات الفرعية (بدون handleBranchCancellation لتجنب العكس المزدوج)
     * 3) تحديث الحالة الرئيسية
     * 4) عكس كل العمولات والأرباح (لكل فرع)
     * 5) استرداد المبلغ الكامل للعميل
     * 6) إشعار الجميع
     */
  /**
 * ✅ إلغاء الطلب الرئيسي من العميل
 *
 * المنهجية:
 * 1) كل DB updates في Transaction واحد بسيط
 * 2) العمليات الخارجية (Commission، Refund، Notifications) بعد الـ Transaction
 */
/**
 * ✅ إلغاء الطلب الرئيسي من العميل
 *
 * المنهجية (مضمونة):
 * 1) DB updates فقط داخل Transaction (بدون استدعاء دوال خارجية)
 * 2) بعد Transaction: عكس العمولات + الاسترداد + الإشعارات (كل واحدة بـ try/catch منفصل)
 */
public function cancelOrder(Order $order, ?string $reason = null): Order
{
    // ✅ التحقق من الحالة
    $cancellableStates = ['pending_payment', 'pending', 'confirmed', 'processing', 'paid', 'partially_refunded'];

    if (!in_array($order->status, $cancellableStates)) {
        throw new \Exception("لا يمكن إلغاء الطلب في حالته الحالية: {$order->status}");
    }

    $wasPaid = in_array($order->payment_status, ['paid', 'partially_refunded']);
    $cancellationReason = $reason ?? 'إلغاء من العميل';

    Log::warning("🚀 بدء إلغاء الطلب {$order->order_number}", [
        'order_id' => $order->id,
        'was_paid' => $wasPaid,
        'reason' => $cancellationReason,
    ]);

    // ================================================================
    // المرحلة 1: DB Updates فقط — Transaction واحد
    // ================================================================
    $cancelledSubOrders = collect();

    DB::transaction(function () use ($order, $cancellationReason, &$cancelledSubOrders) {
        // (أ) تحرير المخزون للطلب الرئيسي
        $this->releaseReservedInventory($order);

        // (ب) إلغاء كل الطلبات الفرعية مباشرة
        $subOrders = SubOrder::where('order_id', $order->id)->get();

        foreach ($subOrders as $subOrder) {
            if (in_array($subOrder->status, ['cancelled', 'delivered', 'returned', 'refunded'])) {
                continue;
            }

            $oldStatus = $subOrder->status;

            $subOrder->update([
                'status'              => 'cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => auth()->id(),
                'cancellation_reason' => $cancellationReason,
            ]);

            OrderStatusHistory::create([
                'sub_order_id' => $subOrder->id,
                'old_status'   => $oldStatus,
                'new_status'   => 'cancelled',
                'changed_by'   => auth()->id(),
                'changer_type' => 'customer',
                'comment'      => $cancellationReason,
                'ip_address'   => request()?->ip(),
            ]);

            $cancelledSubOrders->push($subOrder);
        }

        // (ج) تحديث الطلب الرئيسي
        $oldOrderStatus = $order->status;

        $order->update([
            'status'        => 'cancelled',
            'cancelled_at'  => now(),
            'cancelled_by'  => auth()->id(),
            'cancel_reason' => $cancellationReason,
        ]);

        OrderStatusHistory::create([
            'order_id'     => $order->id,
            'old_status'   => $oldOrderStatus,
            'new_status'   => 'cancelled',
            'changed_by'   => auth()->id(),
            'changer_type' => 'customer',
            'comment'      => $cancellationReason,
            'ip_address'   => request()?->ip(),
        ]);
    });

    Log::warning("✅ اكتمل Transaction — إلغاء {$cancelledSubOrders->count()} طلب فرعي", [
        'order_id' => $order->id,
    ]);

    // ================================================================
    // المرحلة 2: العمليات الخارجية — كل واحدة مستقلة
    // ================================================================

    // (1) ✅ عكس العمولة والأرباح لكل فرع
    foreach ($cancelledSubOrders as $subOrder) {
        try {
            app(CommissionEngine::class)->reverse($subOrder, null);

            Log::warning("✅ عكس عمولة {$subOrder->sub_order_number}", [
                'sub_order_id' => $subOrder->id,
            ]);
        } catch (\Throwable $e) {
            Log::error("❌ فشل عكس عمولة {$subOrder->sub_order_number}: {$e->getMessage()}", [
                'sub_order_id' => $subOrder->id,
                'trace' => $e->getTraceAsString(),
            ]);

            // سجّل في admin_notes للتدخل اليدوي
            $subOrder->update([
                'admin_notes' => ($subOrder->admin_notes ?? '') .
                    "\n⚠️ فشل عكس العمولة: " . $e->getMessage(),
            ]);
        }
    }

    // (2) ✅ استرداد المبلغ للعميل
    if ($wasPaid) {
        try {
            $this->refundCancelledOrder($order, $cancellationReason);
        } catch (\Throwable $e) {
            Log::error("❌ فشل استرداد الطلب {$order->order_number}: {$e->getMessage()}", [
                'order_id' => $order->id,
            ]);
        }
    }

    // (3) ✅ إشعار الفروع
// ✅ بعد notifyBranchesAboutCancellation... أضف:

// إشعار الفرع (تأكيد الإلغاء)
foreach ($cancelledSubOrders as $subOrder) {
    try {
        $branchUser = $subOrder->branch?->user;

        if ($branchUser && class_exists(\App\Notifications\BranchOrderCancelledNotification::class)) {
            $branchUser->notify(
                new \App\Notifications\BranchOrderCancelledNotification(
                    $subOrder,
                    $cancellationReason,
                    'customer'  // ← المُلغِي هو العميل
                )
            );
        }
    } catch (\Throwable $e) {
        Log::warning("⚠️ Branch notify failed: {$e->getMessage()}");
    }
}    try {
        $this->notifyBranchesAboutCancellation($order, $cancellationReason);
    } catch (\Throwable $e) {
        Log::warning("فشل إشعار الفروع: {$e->getMessage()}");
    }
// ✅ بعد notifyBranchesAboutCancellation... أضف:

// إشعار الفرع (تأكيد الإلغاء)
foreach ($cancelledSubOrders as $subOrder) {
    try {
        $branchUser = $subOrder->branch?->user;

        if ($branchUser && class_exists(\App\Notifications\BranchOrderCancelledNotification::class)) {
            $branchUser->notify(
                new \App\Notifications\BranchOrderCancelledNotification(
                    $subOrder,
                    $cancellationReason,
                    'customer'  // ← المُلغِي هو العميل
                )
            );
        }
    } catch (\Throwable $e) {
        Log::warning("⚠️ Branch notify failed: {$e->getMessage()}");
    }
}
    Log::warning("🎉 اكتمل إلغاء الطلب {$order->order_number}");

    return $order->fresh(['subOrders', 'transactions']);
}
    /**
     * ✅ إلغاء الطلب الفرعي من الفرع
     */
  /**
 * ✅ إلغاء طلب فرعي من الفرع
 */
/**
 * ✅ إلغاء طلب فرعي من الفرع
 */
public function handleBranchCancellation(SubOrder $subOrder, string $reason): void
{
    if (in_array($subOrder->status, ['cancelled', 'delivered', 'returned', 'refunded'])) {
        throw new \Exception('لا يمكن إلغاء هذا الطلب في حالته الحالية');
    }

    $order = $subOrder->order;
    $wasPaid = in_array($order->payment_status, ['paid', 'partially_refunded']);

    Log::warning("🚀 BRANCH CANCEL START", ['sub_order_id' => $subOrder->id]);

    // ============================================================
    // المرحلة 1: DB Updates فقط
    // ============================================================
    DB::transaction(function () use ($subOrder, $reason) {
        $oldStatus = $subOrder->status;

        $subOrder->update([
            'status'              => 'cancelled',
            'cancelled_at'        => now(),
            'cancelled_by'        => auth()->id(),
            'cancellation_reason' => $reason,
        ]);

        OrderStatusHistory::create([
            'sub_order_id' => $subOrder->id,
            'old_status'   => $oldStatus,
            'new_status'   => 'cancelled',
            'changed_by'   => auth()->id(),
           'changer_type' => $this->resolveChangerTypeForHistory(auth()->user()),
            'comment'      => $reason,
            'ip_address'   => request()?->ip(),
        ]);

        // تحرير مخزون الطلب الفرعي
        $this->releaseSubOrderInventory($subOrder);
    });

    // ============================================================
    // المرحلة 2: العمليات الخارجية
    // ============================================================

    // (1) إعادة حساب حالة الطلب الرئيسي
    $this->forceRecalculateOrderStatus($order->fresh());

    // (2) عكس العمولة والأرباح
    try {
        app(CommissionEngine::class)->reverse($subOrder->fresh(), null);
        Log::warning("✅ Commission reversed for {$subOrder->sub_order_number}");
    } catch (\Throwable $e) {
        Log::error("❌ reverse() failed: {$e->getMessage()}", [
            'sub_order_id' => $subOrder->id,
            'trace' => $e->getTraceAsString(),
        ]);
    }

    // (3) استرداد المبلغ للعميل (نسبة فعلية)
    if ($wasPaid) {
        try {
            $this->refundSubOrderToCustomer($subOrder->fresh(), $reason);
            Log::warning("✅ Refunded for {$subOrder->sub_order_number}");
        } catch (\Throwable $e) {
            Log::error("❌ Refund failed: {$e->getMessage()}", [
                'sub_order_id' => $subOrder->id,
            ]);
        }
    }

    // (4) ✅ إشعار العميل
    try {
        if (class_exists(\App\Notifications\CustomerOrderCancelledNotification::class)) {
            $order->customer?->user?->notify(
                new \App\Notifications\CustomerOrderCancelledNotification($subOrder->fresh(), $reason)
            );
            Log::warning("✅ Customer notified");
        }
    } catch (\Throwable $e) {
        Log::warning("⚠️ Customer notify failed: {$e->getMessage()}");
    }

    // (5) ✅ إشعار الفرع (الشخص الذي ألغى)
    try {
        $branchUser = $subOrder->branch?->user;

        if ($branchUser && class_exists(\App\Notifications\BranchOrderCancelledNotification::class)) {
            $branchUser->notify(
                new \App\Notifications\BranchOrderCancelledNotification(
                    $subOrder->fresh(),
                    $reason,
                    'branch'
                )
            );
            Log::warning("✅ Branch notified");
        }
    } catch (\Throwable $e) {
        Log::warning("⚠️ Branch notify failed: {$e->getMessage()}");
    }

    Log::warning("🎉 BRANCH CANCEL END", ['sub_order_id' => $subOrder->id]);
}

    /**
     * ✅ عكس كل العمولات والأرباح لطلب ملغي
     */
    protected function reverseEarningsForCancelledOrder(Order $order, string $reason): void
    {
        // ✅ جلب طازج من DB
        $subOrders = SubOrder::where('order_id', $order->id)->get();

        Log::warning("بدء عكس العمولات والأرباح", [
            'order_id' => $order->id,
            'sub_orders_count' => $subOrders->count(),
        ]);

        foreach ($subOrders as $subOrder) {
            try {
                app(CommissionEngine::class)->reverse($subOrder, null);

                Log::warning("✅ تم عكس عمولة الطلب الفرعي {$subOrder->sub_order_number}", [
                    'sub_order_id' => $subOrder->id,
                    'reason' => $reason,
                ]);
            } catch (\Throwable $e) {
                Log::error("❌ فشل عكس عمولة الطلب الفرعي {$subOrder->id}: {$e->getMessage()}", [
                    'sub_order_id' => $subOrder->id,
                    'trace' => $e->getTraceAsString(),
                ]);

                $subOrder->update([
                    'admin_notes' => ($subOrder->admin_notes ?? '') .
                        "\n⚠️ فشل عكس العمولة: " . $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * ✅ استرداد المبلغ الكامل للعميل
     */
    protected function refundCancelledOrder(Order $order, string $reason): void
    {
        try {
            // 1) كل معاملات الدفع الناجحة
            $paymentTransactions = Transaction::where('order_id', $order->id)
                ->whereIn('type', ['payment'])
                ->where('status', 'completed')
                ->orderByDesc('id')
                ->get();

            if ($paymentTransactions->isEmpty()) {
                Log::warning("لا توجد معاملة دفع ناجحة للطلب {$order->order_number}");
                return;
            }

            // 2) المبلغ الإجمالي المُدفوع
            $totalPaid = (float) $paymentTransactions->sum('amount');

            // 3) المبلغ المُسترد مسبقاً
            $totalAlreadyRefunded = (float) Transaction::where('order_id', $order->id)
                ->whereIn('type', ['refund', 'partial_refund'])
                ->where('status', 'completed')
                ->sum('amount');

            // 4) المبلغ المتبقي
            $remainingToRefund = round($totalPaid - $totalAlreadyRefunded, 2);

            if ($remainingToRefund <= 0) {
                Log::warning("الطلب {$order->order_number} تم استرداده بالكامل مسبقاً");
                return;
            }

            // 5) الاسترداد من أحدث معاملة
            $originalTransaction = $paymentTransactions->first();

            $refundTx = app(PaymentService::class)->refund(
                $originalTransaction,
                $remainingToRefund,
                "إلغاء الطلب: {$reason}"
            );

            Log::warning("✅ تم استرداد {$remainingToRefund} للطلب {$order->order_number}");

            // 6) إشعار العميل
            $this->notifyCustomerAboutRefund($order, $refundTx);

        } catch (\Throwable $e) {
            Log::error("فشل استرداد المال للطلب {$order->order_number}: {$e->getMessage()}", [
                'order_id' => $order->id,
                'trace' => $e->getTraceAsString(),
            ]);

            $order->update([
                'admin_notes' => ($order->admin_notes ?? '') .
                    "\n⚠️ فشل استرداد المبلغ تلقائياً — تدخل يدوي مطلوب: " . $e->getMessage(),
            ]);
        }
    }
/**
 * ✅ حساب المبلغ الفعلي المُسترد لطلب فرعي
 *
 * المنطق:
 * 1) نجمع grand_total لكل الطلبات الفرعية
 * 2) نحسب نسبة هذا الطلب الفرعي من الإجمالي
 * 3) نضرب في المبلغ المدفوع فعلياً (sum of payments)
 * 4) نطرح ما استُرد مسبقاً لهذا الطلب الفرعي
 *
 * @return float المبلغ المستحق للاسترداد (≥ 0)
 */
protected function calculateActualSubOrderRefund(SubOrder $subOrder): float
{
    $order = $subOrder->order;

    // 1) مجموع grand_total لكل الطلبات الفرعية
    $allSubOrdersTotal = (float) SubOrder::where('order_id', $order->id)
        ->sum('grand_total');

    if ($allSubOrdersTotal <= 0) {
        return 0;
    }

    // 2) نسبة هذا الطلب الفرعي
    $subOrderRatio = (float) $subOrder->grand_total / $allSubOrdersTotal;

    // 3) المبلغ الكلي المدفوع فعلياً
    $totalPaid = (float) Transaction::where('order_id', $order->id)
        ->where('type', 'payment')
        ->where('status', 'completed')
        ->sum('amount');

    if ($totalPaid <= 0) {
        return 0;
    }

    // 4) المبلغ المستحق لهذا الطلب الفرعي
    $subOrderPaidAmount = round($totalPaid * $subOrderRatio, 2);

    // 5) نطرح ما استُرد مسبقاً لهذا الطلب الفرعي
    $alreadyRefunded = (float) Transaction::where('order_id', $order->id)
        ->whereIn('type', ['refund', 'partial_refund'])
        ->where('status', 'completed')
        ->where('refund_reason', 'like', "%{$subOrder->sub_order_number}%")
        ->sum('amount');

    $remaining = round($subOrderPaidAmount - $alreadyRefunded, 2);

    Log::info('💰 حساب المبلغ الفعلي للاسترداد', [
        'sub_order_number' => $subOrder->sub_order_number,
        'sub_order_grand_total' => $subOrder->grand_total,
        'all_sub_orders_total' => $allSubOrdersTotal,
        'sub_order_ratio' => $subOrderRatio,
        'total_paid' => $totalPaid,
        'sub_order_paid_amount' => $subOrderPaidAmount,
        'already_refunded' => $alreadyRefunded,
        'remaining_to_refund' => $remaining,
    ]);

    return max(0, $remaining);
}
/**
 * ✅ إعادة حساب حالة الدفع للطلب الرئيسي بعد أي عملية استرداد
 *
 * يُحدّث:
 * - paid → كل المبلغ مدفوع بدون استرداد
 * - partially_refunded → استرداد جزئي
 * - refunded → استرداد كامل
 */

/**
 * ✅ إعادة حساب Order.payment_status — لـ COD فقط
 */
public function recalculateOrderPaymentStatus(Order $order): void
{
    if ($order->payment_method !== 'cash_on_delivery') return;

    $subOrders = SubOrder::where('order_id', $order->id)->get();
    $total = $subOrders->count();
    if ($total === 0) return;

    $deliveredCount = $subOrders->where('status', 'delivered')->count();

    $newStatus = match (true) {
        $deliveredCount === 0      => 'pending',
        $deliveredCount === $total => 'paid',
        default                    => 'partially_paid',
    };

    if ($order->payment_status !== $newStatus) {
        $old = $order->payment_status;
        $order->update(['payment_status' => $newStatus]);

        \Illuminate\Support\Facades\Log::warning("💳 Order.payment_status → {$newStatus}", [
            'order_id'        => $order->id,
            'old'             => $old,
            'new'             => $newStatus,
            'delivered_count' => $deliveredCount,
            'total'           => $total,
        ]);
    }
}
    /**
     * ✅ استرداد مبلغ طلب فرعي واحد للعميل (عند الإلغاء من الفرع)
     */
 /**
 * ✅ استرداد مبلغ طلب فرعي واحد للعميل (بالنسبة الفعلية)
 */
protected function refundSubOrderToCustomer(SubOrder $subOrder, string $reason): void
{
    $order = $subOrder->order;

    // إذا لم يُدفع الطلب → لا استرداد
    if (!in_array($order->payment_status, ['paid', 'partially_refunded'])) {
        Log::info("الطلب غير مدفوع — لا استرداد للطلب الفرعي {$subOrder->sub_order_number}");
        return;
    }

    // ✅ حساب المبلغ الفعلي (نسبة من المدفوع)
    $refundAmount = $this->calculateActualSubOrderRefund($subOrder);

    if ($refundAmount <= 0) {
        Log::info("لا يوجد مبلغ للاسترداد — sub_order: {$subOrder->sub_order_number}");
        return;
    }

    try {
        // جلب آخر معاملة دفع
        $originalTransaction = Transaction::where('order_id', $order->id)
            ->where('type', 'payment')
            ->where('status', 'completed')
            ->latest()
            ->first();

        if (!$originalTransaction) {
            Log::warning("لا توجد معاملة دفع للطلب {$order->order_number}");
            return;
        }

        // ✅ استرداد بالمبلغ المُحسوب
        $refundTx = app(PaymentService::class)->refund(
            $originalTransaction,
            $refundAmount,
            "إلغاء {$subOrder->sub_order_number}: {$reason}"
        );

        Log::info("✅ تم استرداد {$refundAmount} للعميل (sub_order: {$subOrder->id})");

        // ✅ تحديث payment_status للطلب الرئيسي
        $this->recalculateOrderPaymentStatus($order->fresh());

        // ✅ إشعار العميل
        if (class_exists(\App\Notifications\RefundProcessedNotification::class)) {
            $order->customer?->user?->notify(new \App\Notifications\RefundProcessedNotification(
                $order,
                $refundTx
            ));
        }

    } catch (\Throwable $e) {
        Log::error("فشل استرداد الطلب الفرعي: {$e->getMessage()}", [
            'sub_order_id' => $subOrder->id,
            'trace' => $e->getTraceAsString(),
        ]);
    }
}

    // =====================================================================
    // 5) الإشعارات
    // =====================================================================

    protected function notifyBranchesAboutCancellation(Order $order, string $reason): void
    {
        $subOrders = SubOrder::where('order_id', $order->id)->get();

        foreach ($subOrders as $subOrder) {
            try {
                $branchUser = $subOrder->branch?->user;
                if (!$branchUser) continue;

                if (!class_exists(\App\Notifications\OrderCancelledNotification::class)) {
                    Log::warning('OrderCancelledNotification class does not exist — skipping');
                    continue;
                }

                $branchUser->notify(
                    new \App\Notifications\OrderCancelledNotification($subOrder, $reason)
                );
            } catch (\Throwable $e) {
                Log::warning("فشل إشعار الفرع: {$e->getMessage()}", [
                    'sub_order_id' => $subOrder->id,
                ]);
            }
        }
    }

    protected function notifyCustomerAboutCancellation(Order $order, string $reason): void
    {
        try {
            $user = $order->customer?->user;
            if (!$user) return;

            if (!class_exists(\App\Notifications\CustomerOrderCancelledNotification::class)) {
                Log::warning('CustomerOrderCancelledNotification class does not exist — skipping');
                return;
            }

            $firstSubOrder = SubOrder::where('order_id', $order->id)->first();
            if ($firstSubOrder) {
                $user->notify(new \App\Notifications\CustomerOrderCancelledNotification(
                    $firstSubOrder,
                    $reason
                ));
            }
        } catch (\Throwable $e) {
            Log::warning("فشل إشعار العميل بالإلغاء: {$e->getMessage()}");
        }
    }

    protected function notifyCustomerAboutRefund(Order $order, Transaction $refundTransaction): void
    {
        try {
            $user = $order->customer?->user;
            if (!$user) return;

            if (!class_exists(\App\Notifications\RefundProcessedNotification::class)) {
                Log::warning('RefundProcessedNotification class does not exist — skipping');
                return;
            }

            $user->notify(new \App\Notifications\RefundProcessedNotification(
                $order,
                $refundTransaction
            ));
        } catch (\Throwable $e) {
            Log::warning("فشل إشعار العميل بالاسترداد: {$e->getMessage()}");
        }
    }

    // =====================================================================
    // 6) إلغاء تلقائي
    // =====================================================================

    public function autoCancelPendingOrders(): int
    {
        $timeoutMinutes = $this->settingsService->get('store', 'payment_timeout_minutes', 30);

        $orders = Order::where('status', 'pending_payment')
            ->where('created_at', '<', now()->subMinutes($timeoutMinutes))
            ->get();

        $cancelledCount = 0;

        foreach ($orders as $order) {
            try {
                $this->cancelOrder($order, 'إلغاء تلقائي لعدم إتمام الدفع');
                $cancelledCount++;
            } catch (\Throwable $e) {
                Log::error("فشل الإلغاء التلقائي للطلب {$order->id}: {$e->getMessage()}");
            }
        }

        return $cancelledCount;
    }

    // =====================================================================
    // 7) إدارة الطلبات الفرعية الأخرى
    // =====================================================================

  public function branchRejectSubOrder(SubOrder $subOrder, string $reason): SubOrder
{
    // ⚠️ اختبار مؤقت — يسمح بالرفض من pending و confirmed
    $allowedForTesting = ['pending', 'confirmed'];

    if (!in_array($subOrder->status, $allowedForTesting)) {
        throw new \Exception('لا يمكن رفض هذا الطلب في حالته الحالية');
    }

    // ⚠️ تعطيل المهلة الزمنية للاختبار
    // if ($subOrder->created_at->diffInMinutes(now()) > 30) {
    //     throw new \Exception('انتهت مهلة الرفض (30 دقيقة)');
    // }

    Log::warning("🧪 رفض اختباري للطلب {$subOrder->sub_order_number}", [
        'old_status' => $subOrder->status,
        'reason' => $reason,
    ]);

    return $this->updateSubOrderStatus($subOrder, 'cancelled', $reason);
}

    public function markOrderAsPaid(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $order->update([
                'payment_status' => 'paid',
                'status'         => 'confirmed',
            ]);

            $subOrders = SubOrder::where('order_id', $order->id)->get();

            foreach ($subOrders as $subOrder) {
                if ($subOrder->status === 'pending') {
                    $subOrder->update(['status' => 'confirmed', 'confirmed_at' => now()]);

                    OrderStatusHistory::create([
                        'sub_order_id' => $subOrder->id,
                        'old_status'   => 'pending',
                        'new_status'   => 'confirmed',
                        'changer_type' => 'system',
                        'comment'      => 'تم تأكيد الطلب بعد الدفع',
                    ]);
                }
            }
        });

        return $order;
    }

    // =====================================================================
    // 8) الفواتير
    // =====================================================================

    public function generateInvoice(SubOrder $subOrder): OrderDocument
    {
        $taxName = $this->settingsService->get('tax', 'tax_name', 'ضريبة القيمة المضافة');
        $taxNumber = $this->settingsService->get('tax', 'tax_number', null);

        $pdf = Pdf::loadView('invoices.branch', [
            'subOrder'  => $subOrder->load('items', 'branch.user', 'order.customer.user'),
            'taxName'   => $taxName,
            'taxNumber' => $taxNumber,
        ]);

        $filename = "invoice-{$subOrder->sub_order_number}.pdf";
        $path = "invoices/{$subOrder->branch_id}/{$filename}";

        Storage::disk('public')->put($path, $pdf->output());

        return OrderDocument::create([
            'sub_order_id' => $subOrder->id,
            'type'         => 'invoice',
            'file_name'    => $filename,
            'file_url'     => Storage::disk('public')->url($path),
            'generated_by' => 'branch',
        ]);
    }

    // =====================================================================
    // 9) توليد الأرقام
    // =====================================================================

    private function generateOrderNumber(): string
    {
        return DB::transaction(function () {
            $year = (int) date('Y');

            $seq = DB::table('order_sequences')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (!$seq) {
                DB::table('order_sequences')->insert([
                    'year'       => $year,
                    'last_id'    => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $next = 1;
            } else {
                $next = $seq->last_id + 1;
                DB::table('order_sequences')
                    ->where('year', $year)
                    ->update(['last_id' => $next, 'updated_at' => now()]);
            }

            return 'ORD-' . $year . '-' . str_pad($next, 6, '0', STR_PAD_LEFT);
        });
    }

    private function generateSubOrderNumber(int $orderId, int $branchId): string
    {
        $year = date('Y');
        $suffix = substr((string) microtime(true), -4);
        return "SUB-{$year}-{$orderId}-{$branchId}-{$suffix}";
    }
}