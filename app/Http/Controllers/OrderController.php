<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\Navigation\NavigationDataService;
use App\Services\SettingsService;
use App\Services\ShippingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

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
 * ✅ إلغاء الطلب
 */
public function cancel(Request $request, Order $order): RedirectResponse|\Illuminate\Http\JsonResponse
{
    if ($order->customer_id !== auth()->user()->customer?->id) {
        if ($request->expectsJson()) return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
        abort(403);
    }

    $cancellableStates = ['pending_payment', 'pending', 'confirmed', 'processing'];
    if (!in_array($order->status, $cancellableStates)) {
        $msg = "لا يمكن إلغاء الطلب في حالته الحالية ({$order->status})";
        return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
    }

    try {
        $this->orderService->cancelOrder($order, $request->input('reason'));
        $order->refresh();

        NavigationDataService::bustCache();
        \Illuminate\Support\Facades\Cache::forget("nav.menu.v4." . auth()->id());

        $msg = 'تم إلغاء الطلب بنجاح. سيتم استرداد المبلغ إلى حسابك خلال 3-5 أيام عمل.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'counts'  => app(NavigationDataService::class)->getCounts(auth()->user()),
            ]);
        }
        return back()->with('success', $msg);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('❌ Cancel FAILED', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        $msg = 'حدث خطأ أثناء الإلغاء: ' . $e->getMessage();
        return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 500) : back()->with('error', $msg);
    }
}

/**
 * ✅ إعادة الطلب
 */
public function reorder(Request $request, Order $order): RedirectResponse|\Illuminate\Http\JsonResponse
{
    if ($order->customer_id !== auth()->user()->customer?->id) {
        if ($request->expectsJson()) return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
        abort(403);
    }

    $reorderableStatuses = ['delivered', 'returned', 'refunded', 'partially_refunded', 'cancelled'];
    if (!in_array($order->status, $reorderableStatuses)) {
        $msg = 'لا يمكن إعادة هذا الطلب في حالته الحالية';
        return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
    }

    try {
        $cart = $this->cartService->getCart();
        $addedCount = 0;
        $skippedCount = 0;

        foreach ($order->items as $item) {
            if (!$item->product || $item->product->status !== 'active') {
                $skippedCount++;
                continue;
            }
            $available = $item->variant?->quantity ?? $item->product->stock_quantity ?? 0;
            if ($available <= 0) {
                $skippedCount++;
                continue;
            }
            try {
                $this->cartService->addItem($item->product, $item->variant, $item->quantity);
                $addedCount++;
            } catch (\Throwable $e) {
                $skippedCount++;
            }
        }

        $msg = "تم إضافة {$addedCount} منتج إلى السلة";
        if ($skippedCount > 0) {
            $msg .= " (تم تخطي {$skippedCount} منتج غير متوفر)";
        }

        NavigationDataService::bustCache();
        \Illuminate\Support\Facades\Cache::forget("nav.menu.v4." . auth()->user()->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => $msg,
                'redirect' => route('cart.index'),
                'counts'   => app(NavigationDataService::class)->getCounts(auth()->user()),
            ]);
        }
        return redirect()->route('cart.index')->with('success', $msg);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('❌ Reorder FAILED', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        $msg = 'فشل إعادة الطلب: ' . $e->getMessage();
        return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 500) : back()->with('error', $msg);
    }
}
/**
 * ✅ تنزيل فاتورة الطلب
 */
/**
 * ✅ تنزيل فاتورة الطلب
 */
/**
 * ✅ تنزيل فاتورة الطلب (مُحسّن للتعامل مع Storage)
 */
public function downloadInvoice(Order $order): \Symfony\Component\HttpFoundation\StreamedResponse|RedirectResponse
{
    if ($order->customer_id !== auth()->user()->customer?->id && !auth()->user()->isAdmin()) {
        abort(403);
    }

    $document = \App\Models\OrderDocument::where('order_id', $order->id)
        ->where('type', 'invoice')
        ->first();

    // إذا لم تكن الفاتورة موجودة، قم بإنشائها
    if (!$document) {
        try {
            $subOrder = $order->subOrders()->first();
            if ($subOrder) {
                $document = $this->orderService->generateInvoice($subOrder);
            } else {
                return back()->with('error', 'لا توجد طلبات فرعية لإنشاء الفاتورة');
            }
        } catch (\Throwable $e) {
            Log::error('Invoice generation failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'فشل توليد الفاتورة: ' . $e->getMessage());
        }
    }

    // استخراج اسم الملف أو المسار من الرابط
    $fileUrl = $document->file_url;
    
    // تنظيف الرابط للحصول على المسار النسبي داخل storage
    $relativePath = parse_url($fileUrl, PHP_URL_PATH);
    $relativePath = preg_replace('#^/?(storage/)?#', '', $relativePath);
    
    // محاولة إيجاد الملف في مجلد public أو مجلد invoices
    $possiblePaths = [
        $relativePath, 
        'invoices/' . basename($fileUrl),
        str_replace('public/', '', $relativePath)
    ];

    foreach ($possiblePaths as $path) {
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, $document->file_name ?? 'invoice.pdf');
        }
    }

    // إذا وصلنا هنا، الملف مفقود فعلاً من السيرفر
    Log::error('Invoice file completely missing on disk', [
        'order_id' => $order->id,
        'file_url' => $fileUrl,
        'tried_paths' => $possiblePaths
    ]);
    
    return back()->with('error', 'عذراً، ملف الفاتورة غير موجود في التخزين. يرجى التواصل مع الدعم الفني.');
}
  
}