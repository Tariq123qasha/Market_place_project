<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnReason;
use App\Models\ReturnRequest;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(protected ReturnService $returnService) {}

    /**
     * عرض جميع طلبات الإرجاع مع فلترة وإحصائيات.
     */
    public function index(Request $request): View
    {
        $returns = ReturnRequest::with(['product', 'customer.user', 'branch.user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->request_type, fn($q) => $q->where('request_type', $request->request_type))
            ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->search, function ($q) use ($request) {
                $q->where('return_number', 'like', "%{$request->search}%")
                  ->orWhereHas('product', fn($p) => $p->where('name', 'like', "%{$request->search}%"));
            })
            ->latest()
            ->paginate(20);

        $stats = [
            'total' => ReturnRequest::count(),
            'pending' => ReturnRequest::where('status', 'pending_review')->count(),
            'approved' => ReturnRequest::where('status', 'awaiting_return')->count(),
            'refunded' => ReturnRequest::where('status', 'refunded')->count(),
        ];

        return view('admin.returns.index', compact('returns', 'stats'));
    }

    /**
     * عرض تفاصيل طلب إرجاع.
     */
    public function show(ReturnRequest $returnRequest): View
    {
        $returnRequest->load([
            'product.images', 'customer.user', 'branch.user',
            'activities.user', 'reason',
            'replacementProduct', 'replacementVariant', 'refundTransaction',
        ]);

        return view('admin.returns.show', compact('returnRequest'));
    }

    /**
     * قرار إداري بقبول/رفض الطلب (للطلبات المتصاعدة).
     */
    public function decision(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $request->validate([
            'decision' => 'required|in:approve,reject',
            'note' => 'nullable|string|max:1000',
        ]);

        try {
            $this->returnService->adminDecision($returnRequest, $request->decision, $request->note);
            return back()->with('success', 'تم تطبيق القرار الإداري');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * فرض استرداد إلزامي (حتى لو لم يكن متصاعداً).
     */
    public function forceRefund(ReturnRequest $returnRequest): RedirectResponse
    {
        try {
            $this->returnService->forceRefund($returnRequest);
            return back()->with('success', 'تم فرض الاسترداد الإلزامي');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض قائمة أسباب الإرجاع.
     */
    public function reasons(): View
    {
        $reasons = ReturnReason::orderBy('position')->paginate(20);
        return view('admin.returns.reasons.index', compact('reasons'));
    }

    /**
     * عرض نموذج إضافة سبب جديد.
     */
    public function createReason(): View
    {
        return view('admin.returns.reasons.create');
    }

    /**
     * حفظ سبب جديد.
     */
    public function storeReason(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason_ar' => 'required|string|max:200',
            'reason_en' => 'nullable|string|max:200',
            'category' => 'required|in:defective,wrong_item,not_as_described,changed_mind,late_delivery,other',
            'requires_images' => 'nullable|boolean',
            'requires_inspection' => 'nullable|boolean',
            'refund_shipping' => 'nullable|boolean',
            'return_shipping_paid_by' => 'required|in:branch,customer,platform',
            'max_days_from_delivery' => 'nullable|integer|min:1|max:30',
            'position' => 'nullable|integer|min:0',
        ]);

        ReturnReason::create([
            'reason_ar' => $validated['reason_ar'],
            'reason_en' => $validated['reason_en'] ?? null,
            'category' => $validated['category'],
            'requires_images' => $request->boolean('requires_images'),
            'requires_inspection' => $request->boolean('requires_inspection'),
            'refund_shipping' => $request->boolean('refund_shipping'),
            'return_shipping_paid_by' => $validated['return_shipping_paid_by'],
            'max_days_from_delivery' => $validated['max_days_from_delivery'] ?? null,
            'position' => $validated['position'] ?? 0,
            'is_active' => true,
        ]);

        return redirect()->route('admin.returns.reasons')
            ->with('success', 'تم إضافة السبب بنجاح');
    }

    /**
     * عرض نموذج تعديل سبب.
     */
    public function editReason(ReturnReason $reason): View
    {
        return view('admin.returns.reasons.edit', compact('reason'));
    }

    /**
     * تحديث سبب إرجاع.
     */
    public function updateReason(Request $request, ReturnReason $reason): RedirectResponse
    {
        $validated = $request->validate([
            'reason_ar' => 'required|string|max:200',
            'reason_en' => 'nullable|string|max:200',
            'category' => 'required|in:defective,wrong_item,not_as_described,changed_mind,late_delivery,other',
            'requires_images' => 'nullable|boolean',
            'requires_inspection' => 'nullable|boolean',
            'refund_shipping' => 'nullable|boolean',
            'return_shipping_paid_by' => 'required|in:branch,customer,platform',
            'max_days_from_delivery' => 'nullable|integer|min:1|max:30',
            'position' => 'nullable|integer|min:0',
        ]);

        $reason->update([
            'reason_ar' => $validated['reason_ar'],
            'reason_en' => $validated['reason_en'] ?? null,
            'category' => $validated['category'],
            'requires_images' => $request->boolean('requires_images'),
            'requires_inspection' => $request->boolean('requires_inspection'),
            'refund_shipping' => $request->boolean('refund_shipping'),
            'return_shipping_paid_by' => $validated['return_shipping_paid_by'],
            'max_days_from_delivery' => $validated['max_days_from_delivery'] ?? null,
            'position' => $validated['position'] ?? $reason->position,
        ]);

        return redirect()->route('admin.returns.reasons')
            ->with('success', 'تم تحديث السبب بنجاح');
    }

    /**
     * تعطيل/تفعيل سبب إرجاع.
     */
    public function toggleReason(ReturnReason $reason): RedirectResponse
    {
        $reason->update(['is_active' => !$reason->is_active]);
        $message = $reason->is_active ? 'تم تفعيل السبب' : 'تم تعطيل السبب';
        return back()->with('success', $message);
    }
}