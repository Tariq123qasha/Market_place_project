<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SettingsService;
use App\Services\ShippingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected CartService $cartService,
        protected PaymentService $paymentService,
        protected ShippingCalculator $shippingCalculator,
        protected SettingsService $settingsService
    ) {}

    /**
     * عرض جميع طلبات العميل.
     */
  public function index(Request $request): View
{
    $perPage = $this->settingsService->get('store', 'products_per_page', 10);

    $orders = Order::with(['subOrders.branch.store', 'items.product'])
        ->where('customer_id', auth()->user()->customer?->id)
        ->when($request->status, fn($q) => $q->where('status', $request->status))
        ->when($request->payment_status, fn($q) => $q->where('payment_status', $request->payment_status))
        ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
        ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sq) use ($request) {
                $sq->where('order_number', 'like', "%{$request->search}%")
                   ->orWhereHas('subOrders', fn($ssq) => $ssq->where('sub_order_number', 'like', "%{$request->search}%"));
            });
        })
        ->latest()
        ->paginate($perPage)
        ->withQueryString();  // ✅ للحفاظ على الفلاتر

    return view('orders.index', compact('orders'));
}
    /**
     * عرض صفحة إتمام الطلب (Checkout).
     */
    public function checkout(Request $request): View|RedirectResponse
    {
        $guestCheckout = $this->settingsService->get('store', 'guest_checkout', true);
        if (!auth()->check() && !$guestCheckout) {
            return redirect()->route('login')
                ->with('error', 'يجب تسجيل الدخول لإتمام عملية الشراء');
        }

        $cart = $this->cartService->getCart();
        $cart->load(['items.variant.optionValues.option', 'items.product.images', 'items.branch.store']);

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'سلتك فارغة');
        }

        $minOrderAmount = $this->settingsService->get('store', 'min_order_amount', 0);
        $maxOrderAmount = $this->settingsService->get('store', 'max_order_amount', null);

        if ($minOrderAmount > 0 && $cart->subtotal < $minOrderAmount) {
            return redirect()->route('cart.index')
                ->with('error', "الحد الأدنى لقيمة الطلب هو {$minOrderAmount} ريال");
        }

        if ($maxOrderAmount && $cart->subtotal > $maxOrderAmount) {
            return redirect()->route('cart.index')
                ->with('error', "الحد الأقصى لقيمة الطلب هو {$maxOrderAmount} ريال");
        }

        $addresses = auth()->user()?->customer?->addresses()->active()->get() ?? collect();

        $selectedAddressId = $request->query('shipping_address_id')
            ?? $addresses->firstWhere('is_default_shipping', true)?->id
            ?? $addresses->first()?->id;

        $selectedShippingMethods = $request->query('shipping_methods', []);

        $shippingGroups = [];
        $totalShipping = 0;

        if ($selectedAddressId) {
            $shippingAddress = $addresses->firstWhere('id', $selectedAddressId);
            if ($shippingAddress && $cart->items->isNotEmpty()) {
                $shippingGroups = $this->shippingCalculator->calculate($cart->items, $shippingAddress);

                if (isset($shippingGroups['_error'])) {
                    return redirect()->route('cart.index')
                        ->with('error', $shippingGroups['_error']);
                }

                foreach ($shippingGroups as $branchId => $group) {
                    if (isset($selectedShippingMethods[$branchId])) {
                        $method = collect($group['methods'])->firstWhere('id', $selectedShippingMethods[$branchId]);
                        if ($method) {
                            $totalShipping += $method['cost'];
                        }
                    }
                }
            }
        }

        $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);
        $availablePaymentMethods = ['card', 'wallet'];
        if ($codEnabled) {
            $availablePaymentMethods[] = 'cash_on_delivery';
        }

        return view('orders.checkout', compact(
            'cart',
            'addresses',
            'shippingGroups',
            'selectedAddressId',
            'selectedShippingMethods',
            'totalShipping',
            'availablePaymentMethods'
        ));
    }

    /**
     * إنشاء طلب جديد من السلة.
     */
   public function store(Request $request): RedirectResponse
{
    // ═══════════════════════════════════════════════════════════
    // 1) التحقق من السماح بالدفع كزائر
    // ═══════════════════════════════════════════════════════════
    $guestCheckout = $this->settingsService->get('store', 'guest_checkout', true);
    if (!auth()->check() && !$guestCheckout) {
        return redirect()->route('login')
            ->with('error', 'يجب تسجيل الدخول لإتمام عملية الشراء');
    }

    // ═══════════════════════════════════════════════════════════
    // 2) طرق الدفع المتاحة
    // ═══════════════════════════════════════════════════════════
    $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);
    $allowedPaymentMethods = ['card', 'wallet'];
    if ($codEnabled) {
        $allowedPaymentMethods[] = 'cash_on_delivery';
    }
    $allowedPaymentString = implode(',', $allowedPaymentMethods);

    // ═══════════════════════════════════════════════════════════
    // 3) Validation
    // ═══════════════════════════════════════════════════════════
    $request->validate([
        'shipping_address_id' => ['required', 'exists:addresses,id'],
        'payment_method'      => ['required', "in:{$allowedPaymentString}"],
        'shipping_methods'    => ['required', 'array'],
        'shipping_methods.*'  => ['required', 'integer', 'exists:shipping_methods,id'],
        'notes'               => ['nullable', 'string', 'max:500'],
    ], [
        'shipping_address_id.required' => 'عنوان الشحن مطلوب',
        'payment_method.required'      => 'طريقة الدفع مطلوبة',
        'payment_method.in'            => 'طريقة الدفع المختارة غير متاحة',
        'shipping_methods.required'    => 'يجب اختيار طريقة شحن لكل فرع',
    ]);

    // ═══════════════════════════════════════════════════════════
    // ✅ 4) متغيرات خارج try (للوصول في catch)
    // ═══════════════════════════════════════════════════════════
    $order = null;

    try {
        // ─────────────────────────────────────────────
        // 4.1) جلب السلة والتحقق من الحد الأدنى
        // ─────────────────────────────────────────────
        $cart = $this->cartService->getCart();

        $minOrderAmount = $this->settingsService->get('store', 'min_order_amount', 0);
        if ($minOrderAmount > 0 && $cart->subtotal < $minOrderAmount) {
            return back()->with('error', "الحد الأدنى لقيمة الطلب هو {$minOrderAmount} ريال");
        }

        // ─────────────────────────────────────────────
        // 4.2) إنشاء الطلب (بدون عمولة — تُحسب بعد الدفع)
        // ─────────────────────────────────────────────
        $order = $this->orderService->createFromCart($cart, $request->all());

        Log::info("✅ Order created", [
            'order_id'       => $order->id,
            'order_number'   => $order->order_number,
            'payment_method' => $request->payment_method,
        ]);
        // ✅ إبطال عدادات السلة والشحنات
\App\Services\Navigation\NavigationDataService::bustCache();
\Illuminate\Support\Facades\Cache::forget("nav.menu.v4." . auth()->id());

        // ─────────────────────────────────────────────
        // 4.3) معالجة الدفع حسب الطريقة
        // ─────────────────────────────────────────────
        switch ($request->payment_method) {

            // ═══ الدفع عند الاستلام ═══
            case 'cash_on_delivery':
                $this->paymentService->processCodPayment($order);
                return redirect()
                    ->route('payment.success', $order)
                    ->with('success', 'تم تأكيد طلبك. ستدفع عند الاستلام.');

            // ═══ الدفع من المحفظة ═══
            case 'wallet':
                $this->paymentService->processWalletPayment($order);
                return redirect()
                    ->route('payment.success', $order)
                    ->with('success', 'تم الدفع من المحفظة بنجاح');

            // ═══ الدفع بالبطاقة ═══
            case 'card':
            default:
                return redirect()
                    ->route('payment.show', $order)
                    ->with('success', 'تم إنشاء طلبك. أكمل الدفع الآن.');
        }

    } catch (\Throwable $e) {

        // ═══════════════════════════════════════════════════════════
        // 5) تسجيل الخطأ
        // ═══════════════════════════════════════════════════════════
        Log::error('Order creation / payment FAILED', [
            'user_id'        => auth()->id(),
            'payment_method' => $request->payment_method,
            'order_id'       => $order?->id,
            'error'          => $e->getMessage(),
            'file'           => $e->getFile(),
            'line'           => $e->getLine(),
            'trace'          => $e->getTraceAsString(),
        ]);

        // ═══════════════════════════════════════════════════════════
        // ✅ 6) Rollback: إلغاء الطلب إذا أُنشئ
        // ═══════════════════════════════════════════════════════════
        if ($order instanceof \App\Models\Order) {
            try {
                // ✅ تحقق: هل الطلب لم يُدفع بعد؟
                if (!in_array($order->payment_status, ['paid', 'partially_refunded'])) {

                    $this->orderService->cancelOrder(
                        $order,
                        'فشل الدفع: ' . $e->getMessage()
                    );

                    Log::warning("🔄 Order #{$order->id} auto-cancelled after payment failure");
                } else {
                    Log::info("ℹ️ Order #{$order->id} is paid — no cancellation needed");
                }

            } catch (\Throwable $cancelError) {
                Log::error("❌ Failed to cancel order #{$order->id}", [
                    'error' => $cancelError->getMessage(),
                    'trace' => $cancelError->getTraceAsString(),
                ]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 7) رسالة خطأ واضحة للعميل
        // ═══════════════════════════════════════════════════════════
        $errorMessage = match (true) {
            $e instanceof \App\Exceptions\PaymentException => $e->getMessage(),
            str_contains($e->getMessage(), 'الرصيد')       => 'رصيد المحفظة غير كافٍ',
            str_contains($e->getMessage(), 'الكمية')       => $e->getMessage(),
            str_contains($e->getMessage(), 'الشحن')        => $e->getMessage(),
            default                                         => 'حدث خطأ أثناء معالجة طلبك. يرجى المحاولة مرة أخرى.',
        };

        return back()
            ->withInput()
            ->with('error', $errorMessage);
    }
}

    /**
     * عرض تفاصيل طلب.
     */
  public function show(Order $order): View
{
    if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
        abort(403);
    }

    $order->load([
        'subOrders.items.product',
        'subOrders.branch.store',
        'subOrders.branch.user',
        'subOrders.shipments',
        'subOrders.deliveryTask.agent',          // ✅ جديد
        'subOrders.deliveryTask.proof',          // ✅ جديد
        'subOrders.deliveryTask.attempts',       // ✅ جديد
        'subOrders.deliveryTask.logs',           // ✅ جديد
        'statusHistory.changedBy',
        'shippingAddress',
        'transactions',
        'documents',
    ]);

    return view('orders.show', compact('order'));
}

    /**
     * ✅ إلغاء الطلب — محدّث مع تسجيل شامل ومعالجة كاملة
     */
   public function cancel(Request $request, Order $order): RedirectResponse
{
    // ✅ Logging للتشخيص
    Log::warning('🚨 OrderController::cancel CALLED', [
        'order_id'     => $order->id,
        'order_number' => $order->order_number,
        'order_status' => $order->status,
        'payment_status' => $order->payment_status,
        'user_id'      => auth()->id(),
        'reason'       => $request->input('reason'),
    ]);

    // ✅ التحقق من الملكية
    if ($order->customer_id !== auth()->user()->customer?->id) {
        Log::warning('❌ Cancel: Not owner');
        abort(403);
    }

    // ✅ حالات قابلة للإلغاء
    $cancellableStates = ['pending_payment', 'pending', 'confirmed', 'processing'];

    if (!in_array($order->status, $cancellableStates)) {
        Log::warning('❌ Cancel: Not cancellable', ['status' => $order->status]);
        return back()->with('error', "لا يمكن إلغاء الطلب في حالته الحالية ({$order->status})");
    }

    // ✅ تحقق: هل هناك طلبات فرعية قابلة للإلغاء؟
    $cancellableSubOrders = $order->subOrders()
        ->whereNotIn('status', ['cancelled', 'delivered', 'returned', 'refunded'])
        ->count();

    if ($cancellableSubOrders === 0) {
        Log::warning('❌ Cancel: No cancellable sub-orders');
        return back()->with('error', 'لا توجد طلبات فرعية قابلة للإلغاء');
    }

    try {
        Log::warning('✅ Calling OrderService::cancelOrder...', ['order_id' => $order->id]);

        $this->orderService->cancelOrder($order, $request->input('reason'));

        $order->refresh();

        Log::warning('✅ cancelOrder RETURNED', [
            'order_id'     => $order->id,
            'new_status'   => $order->status,
            'payment_status' => $order->payment_status,
        ]);

        return back()->with('success', 'تم إلغاء الطلب بنجاح. سيتم استرداد المبلغ إلى حسابك خلال 3-5 أيام عمل.');

    } catch (\Throwable $e) {
        Log::error('❌ Cancel FAILED', [
            'order_id' => $order->id,
            'error'    => $e->getMessage(),
            'file'     => $e->getFile(),
            'line'     => $e->getLine(),
            'trace'    => $e->getTraceAsString(),
        ]);

        return back()->with('error', 'حدث خطأ أثناء الإلغاء: ' . $e->getMessage());
    }
}
/**
 * ✅ تنزيل فاتورة الطلب
 */
public function downloadInvoice(Order $order): \Symfony\Component\HttpFoundation\BinaryFileResponse|RedirectResponse
{
    // ✅ التحقق من الملكية
    if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
        abort(403);
    }

    // ✅ ابحث عن أول فاتورة في الطلب
    $document = \App\Models\OrderDocument::where('order_id', $order->id)
        ->where('type', 'invoice')
        ->first();

    // ✅ إن لم توجد → أنشئها
    if (!$document) {
        try {
            $subOrder = $order->subOrders()->first();
            if ($subOrder) {
                $document = $this->orderService->generateInvoice($subOrder);
            } else {
                return back()->with('error', 'لا توجد طلبات فرعية لإنشاء الفاتورة');
            }
        } catch (\Throwable $e) {
            Log::error('Invoice generation failed', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
            return back()->with('error', 'فشل توليد الفاتورة: ' . $e->getMessage());
        }
    }

    // ✅ تحقق من وجود الملف
    $filePath = public_path('storage/' . str_replace('storage/', '', $document->file_url));

    if (!file_exists($filePath)) {
        return back()->with('error', 'ملف الفاتورة غير موجود');
    }

    return response()->download($filePath, $document->file_name);
}
    /**
     * إعادة الطلب.
     */
    public function reorder(Order $order): RedirectResponse
{
    // ✅ التحقق من الملكية
    if ($order->customer_id !== auth()->user()->customer?->id) {
        abort(403);
    }

    // ✅ Logging
    Log::info('🔄 OrderController::reorder', [
        'order_id' => $order->id,
        'status'   => $order->status,
    ]);

    // ✅ تحقق: هل الطلب قابل لإعادة الطلب؟
    $reorderableStatuses = ['delivered', 'returned', 'refunded', 'partially_refunded', 'cancelled'];

    if (!in_array($order->status, $reorderableStatuses)) {
        return back()->with('error', 'لا يمكن إعادة هذا الطلب في حالته الحالية');
    }

    try {
        $cart = $this->cartService->getCart();
        $addedCount = 0;
        $skippedCount = 0;

        foreach ($order->items as $item) {
            // ✅ تحقق من أن المنتج لا يزال نشطاً
            if (!$item->product || $item->product->status !== 'active') {
                $skippedCount++;
                continue;
            }

            // ✅ تحقق من توفر المخزون
            $available = $item->variant?->quantity ?? $item->product->stock_quantity ?? 0;
            if ($available <= 0) {
                $skippedCount++;
                continue;
            }

            try {
                $this->cartService->addItem(
                    $item->product,
                    $item->variant,
                    $item->quantity
                );
                $addedCount++;
            } catch (\Throwable $e) {
                Log::warning("فشل إضافة منتج للسلة عند reorder", [
                    'product_id' => $item->product_id,
                    'error'      => $e->getMessage(),
                ]);
                $skippedCount++;
            }
        }

        $message = "تم إضافة {$addedCount} منتج إلى السلة";
        if ($skippedCount > 0) {
            $message .= " (تم تخطي {$skippedCount} منتج غير متوفر)";
        }

        return redirect()->route('cart.index')->with('success', $message);

    } catch (\Throwable $e) {
        Log::error('❌ Reorder FAILED', [
            'order_id' => $order->id,
            'error'    => $e->getMessage(),
        ]);
        return back()->with('error', 'فشل إعادة الطلب: ' . $e->getMessage());
    }
}
}