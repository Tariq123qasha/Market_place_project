<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ReturnReason;
use App\Models\ReturnRequest;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(
        protected ReturnService $returnService
    ) {}

    // ═══════════════════════════════════════════════════════════
    // 1) القائمة
    // ═══════════════════════════════════════════════════════════
    public function index(): View
    {
      
        $returns = ReturnRequest::where('customer_id', auth()->user()->customer->id)
            ->with(['product.images', 'branch.user', 'branch.store', 'reason', 'subOrder'])
            ->latest()
            ->paginate(15);

        // ✅ إحصائيات
        $stats = [
            'total'      => ReturnRequest::where('customer_id', auth()->user()->customer->id)->count(),
            'pending'    => ReturnRequest::where('customer_id', auth()->user()->customer->id)
                ->whereIn('status', ['pending_review', 'awaiting_return', 'item_shipped_back', 'item_received', 'inspecting'])
                ->count(),
            'completed'  => ReturnRequest::where('customer_id', auth()->user()->customer->id)
                ->whereIn('status', ['refunded', 'replaced', 'completed'])
                ->count(),
            'rejected'   => ReturnRequest::where('customer_id', auth()->user()->customer->id)
                ->where('status', 'rejected')
                ->count(),
        ];

        return view('customer.returns.index', compact('returns', 'stats'));
    }

    // ═══════════════════════════════════════════════════════════
    // 2) إنشاء طلب إرجاع
    // ═══════════════════════════════════════════════════════════
    public function create(Order $order, OrderItem $orderItem): View|RedirectResponse
    {
        $this->authorizeOrderItem($order, $orderItem);

        if ($order->status !== 'delivered') {
            return redirect()->route('orders.show', $order)
                ->with('error', 'يمكن الإرجاع فقط للطلبات المُسلَّمة');
        }

        if (!$orderItem->subOrder?->delivered_at) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'الطلب الفرعي لم يُسلَّم بعد');
        }

        // ✅ منع إنشاء طلب مكرر
        $existing = ReturnRequest::where('order_item_id', $orderItem->id)
            ->whereNotIn('status', ['cancelled', 'rejected', 'refunded', 'replaced', 'completed'])
            ->first();

        if ($existing) {
            return redirect()->route('customer.returns.show', $existing)
                ->with('info', 'لديك طلب إرجاع قيد المعالجة لهذا المنتج');
        }

        $reasons = ReturnReason::active()->orderBy('position')->get();

        // ✅ البدائل المتاحة من نفس الفرع
        $availableReplacements = ProductVariant::with(['product', 'optionValues.option'])
            ->whereHas('product', function ($q) use ($orderItem) {
                $q->where('branch_id', $orderItem->subOrder->branch_id)
                  ->where('status', 'active')
                  ->where('id', '!=', $orderItem->product_id);
            })
            ->where('is_active', true)
            ->where('quantity', '>', 0)
            ->orderBy('price')
            ->take(50)
            ->get();

        return view('customer.returns.create', compact(
            'order',
            'orderItem',
            'reasons',
            'availableReplacements'
        ));
    }

    // ═══════════════════════════════════════════════════════════
    // 3) حفظ طلب الإرجاع
    // ═══════════════════════════════════════════════════════════
    public function store(Request $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        $this->authorizeOrderItem($order, $orderItem);
$validated = $request->validate([
    'return_reason_id'        => ['required', 'exists:return_reasons,id'],
    'description'             => ['required', 'string', 'min:50', 'max:2000'],
    'quantity'                => ['required', 'integer', 'min:1', 'max:' . $orderItem->quantity],
    'request_type'            => ['required', 'in:return,replacement,refund_only'],

    // ✅ refund_method: nullable + required_if
    'refund_method'           => [
        'nullable',
        'required_if:request_type,return,refund_only',
        'in:original,wallet,bank_transfer',
    ],

    // ✅ replacement_variant_id: nullable + required_if + exists
    'replacement_variant_id'  => [
        'nullable',
        'required_if:request_type,replacement',
        'integer',
        'exists:product_variants,id',
    ],

    'images'                  => ['nullable', 'array', 'max:5'],
    'images.*'                => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
], [
    'return_reason_id.required'             => 'يجب اختيار سبب الإرجاع',
    'description.min'                       => 'الوصف يجب أن يكون 50 حرفاً على الأقل',
    'quantity.max'                          => "الكمية لا يمكن أن تتجاوز {$orderItem->quantity}",
    'refund_method.required_if'             => 'يجب اختيار طريقة الاسترداد',
    'refund_method.in'                      => 'طريقة الاسترداد غير صالحة',
    'replacement_variant_id.required_if'    => 'يجب اختيار المنتج البديل',
    'replacement_variant_id.exists'         => 'المنتج البديل المختار غير موجود',
]);

$images = [];
if ($request->hasFile('images')) {
    $destinationPath = public_path('returns');
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($destinationPath)) {
        mkdir($destinationPath, 0755, true);
    }

    foreach ($request->file('images') as $image) {
        // توليد اسم فريد للصورة لمنع تداخل الأسماء
        $filename = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
        
        // نقل الصورة مباشرة إلى المجلد العام
        $image->move($destinationPath, $filename);
        
        // حفظ المسار النسبي كما يتوقعه الـ Blade (مثال: returns/1728_abc.jpg)
        $images[] = 'returns/' . $filename;
    }
}

        try {
            $returnRequest = $this->returnService->create(
                $order,
                $orderItem,
                array_merge($validated, ['images' => $images]),
                auth()->user()->customer
            );

            return redirect()
                ->route('customer.returns.show', $returnRequest)
                ->with('success', 'تم تقديم طلب الإرجاع بنجاح. سيتم مراجعته من قبل الفرع.');

        } catch (\App\Exceptions\ReturnException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('فشل إنشاء طلب إرجاع', [
                'order_id'      => $order->id,
                'order_item_id' => $orderItem->id,
                'error'         => $e->getMessage(),
                'trace'         => $e->getTraceAsString(),
            ]);
            return back()->withInput()
                ->with('error', 'حدث خطأ أثناء تقديم الطلب. يرجى المحاولة مرة أخرى.');
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 4) عرض تفاصيل الطلب
    // ═══════════════════════════════════════════════════════════
 public function show(ReturnRequest $returnRequest): View
{
    $this->authorizeReturn($returnRequest);

    $returnRequest->load([
        'product.images',
        'orderItem.variant',
        'branch.user',
        'branch.store',
        'order',
        'subOrder',
        'reason',
        'activities.user',
        'replacementVariant.product',
        'replacementVariant.optionValues.option',
        'refundTransaction',
    ]);

    // ✅ تحميل حركات المحفظة المرتبطة بالاستبدال
    $walletTransactions = collect();

    if ($returnRequest->request_type === 'replacement'
        && $returnRequest->status === 'replaced') {

        $walletTransactions = \App\Models\WalletTransaction::where(function ($q) use ($returnRequest) {
                $q->where('reference_type', 'return_replacement')
                  ->where('reference_id', $returnRequest->id);
            })
            ->orWhere(function ($q) use ($returnRequest) {
                $q->where('reference_type', 'return_replacement_commission')
                  ->where('reference_id', $returnRequest->id);
            })
            ->with('wallet.user')
            ->orderBy('created_at')
            ->get();
    }

    // ✅ أيضًا لعمليات الاسترداد
    if ($returnRequest->status === 'refunded') {
        $walletTransactions = \App\Models\WalletTransaction::where('reference_type', 'return')
            ->where('reference_id', $returnRequest->id)
            ->with('wallet.user')
            ->orderBy('created_at')
            ->get();
    }

    return view('customer.returns.show', compact('returnRequest', 'walletTransactions'));
}
    // ═══════════════════════════════════════════════════════════
    // 5) إلغاء الطلب
    // ═══════════════════════════════════════════════════════════
    public function cancel(ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        // ✅ لا يمكن الإلغاء بعد الشحن
        if (in_array($returnRequest->status, [
            'item_shipped_back', 'item_received', 'inspecting',
            'refunded', 'replaced', 'completed',
        ])) {
            return back()->with('error', 'لا يمكن إلغاء الطلب في هذه المرحلة');
        }

        try {
            $this->returnService->cancel($returnRequest);
            return back()->with('success', 'تم إلغاء طلب الإرجاع');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 6) ✅ شحن المنتج المرتجع
    // ═══════════════════════════════════════════════════════════
    public function ship(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        if ($returnRequest->status !== 'awaiting_return') {
            return back()->with('error', 'لا يمكن تسجيل الشحن في هذه المرحلة');
        }

        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'carrier'         => ['nullable', 'string', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ], [
            'tracking_number.required' => 'رقم التتبع مطلوب',
        ]);

        try {
            $this->returnService->customerShip($returnRequest, $validated);

            return back()->with('success',
                'تم تسجيل شحن الإرجاع. سيتم إشعار الفرع فور وصول المنتج.');
        } catch (\Throwable $e) {
            Log::error('فشل تسجيل شحن الإرجاع', [
                'return_id' => $returnRequest->id,
                'error'     => $e->getMessage(),
            ]);
            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 7) ✅ اختيار بديل (للطلبات التي تم تحويلها من replacement)
    // ═══════════════════════════════════════════════════════════
    public function selectReplacement(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        if ($returnRequest->status !== 'awaiting_return') {
            return back()->with('error', 'لا يمكن تعديل البديل في هذه المرحلة');
        }

        $validated = $request->validate([
            'replacement_variant_id' => ['required', 'exists:product_variants,id'],
        ]);

        try {
            $variant = ProductVariant::with('product')->findOrFail($validated['replacement_variant_id']);

            // ✅ التحقق من الملكية والتوفر
            if ($variant->product->branch_id !== $returnRequest->branch_id) {
                return back()->with('error', 'المنتج البديل يجب أن يكون من نفس الفرع');
            }
            if ($variant->quantity < $returnRequest->quantity) {
                return back()->with('error', "الكمية المتوفرة: {$variant->quantity}");
            }

            $priceDiff = ($variant->price - $returnRequest->orderItem->unit_price) * $returnRequest->quantity;

            $returnRequest->update([
                'request_type'                  => 'replacement',
                'replacement_variant_id'        => $variant->id,
                'replacement_price_difference'  => $priceDiff,
                'price_difference_action'       => $priceDiff > 0 ? 'charge' : ($priceDiff < 0 ? 'refund' : 'none'),
            ]);

            return back()->with('success', 'تم تحديث المنتج البديل');

        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 8) تصعيد للمشرف
    // ═══════════════════════════════════════════════════════════
    public function escalate(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        try {
            $this->returnService->escalate($returnRequest, $validated['reason']);
            return back()->with('success', 'تم تصعيد الطلب للإدارة');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // Authorization
    // ═══════════════════════════════════════════════════════════
    private function authorizeReturn(ReturnRequest $returnRequest): void
    {
        if ($returnRequest->customer_id !== auth()->user()->customer?->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا الطلب');
        }
    }

    private function authorizeOrderItem(Order $order, OrderItem $orderItem): void
    {
        if ($order->customer_id !== auth()->user()->customer?->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا الطلب');
        }

        if ($orderItem->order_id !== $order->id) {
            abort(404, 'عنصر الطلب غير موجود في هذا الطلب');
        }
    }
}