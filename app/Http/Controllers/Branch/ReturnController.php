<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(protected ReturnService $returnService) {}

    /**
     * عرض جميع طلبات الإرجاع الخاصة بالفرع.
     */
    public function index(Request $request): View
    {
        $returns = ReturnRequest::where('branch_id', auth()->user()->branch->id)
            ->with('product', 'customer.user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('branch.returns.index', compact('returns'));
    }

    /**
     * عرض تفاصيل طلب إرجاع.
     */
  public function show(ReturnRequest $returnRequest): View
{
    $this->authorizeReturn($returnRequest);

    $returnRequest->load([
        'product.images',
        'orderItem.variant',
        'customer.user',
        'order',
        'subOrder',
        'reason',
        'activities.user',
        'replacementVariant.product',
        'replacementVariant.optionValues.option',
        'refundTransaction',
    ]);

    // ✅ حركات المحفظة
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

    if ($returnRequest->status === 'refunded') {
        $walletTransactions = \App\Models\WalletTransaction::where('reference_type', 'return')
            ->where('reference_id', $returnRequest->id)
            ->with('wallet.user')
            ->orderBy('created_at')
            ->get();
    }

    // ✅ قائمة البدائل (للتعديل)
    $availableReplacements = collect();
    if ($returnRequest->status === 'pending_review') {
        $availableReplacements = \App\Models\ProductVariant::with(['product', 'optionValues.option'])
            ->whereHas('product', function ($q) use ($returnRequest) {
                $q->where('branch_id', $returnRequest->branch_id)
                  ->where('status', 'active')
                  ->where('id', '!=', $returnRequest->product_id);
            })
            ->where('is_active', true)
            ->where('quantity', '>', 0)
            ->orderBy('price')
            ->take(50)
            ->get();
    }

    return view('branch.returns.show', compact(
        'returnRequest',
        'walletTransactions',
        'availableReplacements'
    ));
}
    /**
     * الموافقة على طلب الإرجاع.
     */
 public function approve(Request $request, ReturnRequest $returnRequest): RedirectResponse
{
    $this->authorizeReturn($returnRequest);

    // ✅ فحص حالة COD + same method
    $paymentMethod = $returnRequest->order->payment_method ?? null;
    $refundMethod  = $returnRequest->refund_method ?? 'original';

    $isCodSameMethod = $paymentMethod === 'cash_on_delivery'
        && in_array($refundMethod, ['original', 'same', null, ''], true);

    // ✅ Validation ديناميكي
    $request->validate([
        'return_shipping_cost'    => 'nullable|numeric|min:0',
        'return_shipping_paid_by' => [
            'nullable',
            $isCodSameMethod
                ? 'in:none'
                : 'in:branch,customer,platform',
        ],
        'notes'                   => 'nullable|string|max:1000',
    ], [
        'return_shipping_paid_by.in' => 'قيمة "من يتحمل تكلفة الشحن" غير صالحة',
    ]);

    try {
        $this->returnService->branchApprove($returnRequest, $request->all());

        return back()->with('success', 'تمت الموافقة على طلب الإرجاع');

    } catch (\Throwable $e) {
        \Log::error('فشل الموافقة على الإرجاع', [
            'return_id' => $returnRequest->id,
            'error'     => $e->getMessage(),
            'trace'     => $e->getTraceAsString(),
        ]);

        return back()->with('error', $e->getMessage());
    }
}

    /**
     * رفض طلب الإرجاع.
     */
    public function reject(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        try {
            $this->returnService->branchReject($returnRequest, $request->reason);
            return back()->with('success', 'تم رفض طلب الإرجاع');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تأكيد استلام المنتج المرتجع.
     */
    public function receive(ReturnRequest $returnRequest): RedirectResponse
    {
        $this->authorizeReturn($returnRequest);

        try {
            $this->returnService->branchReceive($returnRequest);
            return back()->with('success', 'تم تأكيد استلام المنتج');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * فحص المنتج واتخاذ قرار.
     */
 public function inspect(Request $request, ReturnRequest $returnRequest): RedirectResponse
{
    $this->authorizeReturn($returnRequest);

    $validated = $request->validate([
        'approve'            => ['required', 'boolean'],
        'note'               => ['nullable', 'string', 'max:1000'],
        'product_condition'  => ['nullable', 'in:good,damaged,defective'],
    ]);

    try {
        $this->returnService->inspect(
            $returnRequest,
            (bool) $validated['approve'],
            $validated['note'] ?? null,
            $validated['product_condition'] ?? 'good'
        );

        $message = $validated['approve']
            ? 'تم قبول الفحص ومعالجة الطلب'
            : 'تم رفض المنتج بعد الفحص';

        return back()->with('success', $message);

    } catch (\Throwable $e) {
        \Log::error('فشل الفحص', [
            'return_id' => $returnRequest->id,
            'error'     => $e->getMessage(),
        ]);

        return back()->with('error', $e->getMessage());
    }
}
    /**
     * تحقق مخصص: يسمح فقط للفرع صاحب الطلب.
     */
    private function authorizeReturn(ReturnRequest $returnRequest): void
    {
        if ($returnRequest->branch_id !== auth()->user()->branch->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا الطلب');
        }
    }
}