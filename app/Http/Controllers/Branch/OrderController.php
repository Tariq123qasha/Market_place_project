<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * عرض طلبات الفرع مع فلترة.
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;
        if (!$branch) {
            abort(403);
        }

        $subOrders = SubOrder::with(['order.customer.user', 'items.product'])
            ->withCount('shipments')
            ->where('branch_id', $branch->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sq) use ($request) {
                    $sq->where('sub_order_number', 'like', "%{$request->search}%")
                       ->orWhereHas('order.customer.user', fn($uq) => $uq->where('email', 'like', "%{$request->search}%"));
                });
            })
            ->latest()
            ->paginate(10);

        return view('branch.orders.index', compact('subOrders'));
    }

    /**
     * عرض تفاصيل طلب فرعي.
     */
    public function show(SubOrder $subOrder): View
    {
        $this->authorizeSubOrder($subOrder);

        $subOrder->load([
            'order.customer.user',
            'order.shippingAddress',
            'items.product',
            'statusHistory.changedBy',
            'shipments',
            'documents',
        ]);

        return view('branch.orders.show', compact('subOrder'));
    }

    /**
     * ✅ تحديث حالة طلب فرعي
     *
     * يدعم:
     * - confirmed / processing / shipped / delivered
     * - cancelled → يستدعي handleBranchCancellation الكامل
     */
    public function updateStatus(Request $request, SubOrder $subOrder): RedirectResponse
    {
        $this->authorizeSubOrder($subOrder);

        $request->validate([
            'status' => ['required', 'in:confirmed,processing,shipped,delivered,cancelled'],
            'comment' => ['nullable', 'string', 'max:500'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'shipping_company' => ['nullable', 'string', 'max:100'],
        ]);

        // ✅ Log للتشخيص
        Log::warning('🚨 Branch\OrderController::updateStatus CALLED', [
            'sub_order_id' => $subOrder->id,
            'sub_order_number' => $subOrder->sub_order_number,
            'old_status' => $subOrder->status,
            'new_status' => $request->status,
            'branch_id' => $subOrder->branch_id,
            'user_id' => auth()->id(),
        ]);

        // ✅ حفظ معلومات الشحن إذا أُرسلت
        if ($request->filled('tracking_number') || $request->filled('shipping_company')) {
            $subOrder->update([
                'shipping_tracking_number' => $request->tracking_number ?: $subOrder->shipping_tracking_number,
                'shipping_company' => $request->shipping_company ?: $subOrder->shipping_company,
            ]);
        }

        try {
            // ✅ استدعاء orderService (يتعامل مع cancelled بطريقة خاصة)
            $this->orderService->updateSubOrderStatus(
                $subOrder->fresh(),
                $request->status,
                $request->comment
            );

            // ✅ تحقق من النتيجة
            $subOrder->refresh();

            Log::warning('✅ Status updated successfully', [
                'sub_order_id' => $subOrder->id,
                'new_status' => $subOrder->status,
            ]);

            $message = $request->status === 'cancelled'
                ? 'تم إلغاء الطلب الفرعي وإرجاع المبلغ للعميل ✅'
                : 'تم تحديث حالة الطلب ✅';

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            Log::error('❌ Status update FAILED', [
                'sub_order_id' => $subOrder->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'فشل تحديث الحالة: ' . $e->getMessage());
        }
    }

    /**
     * ✅ رفض/إلغاء الطلب من الفرع
     *
     * يستدعي handleBranchCancellation الذي يعكس العمولة والأرباح ويسترجع المال.
     */
    public function reject(Request $request, SubOrder $subOrder): RedirectResponse
    {
         // ✅ الفحص الحاسم
        $this->authorizeSubOrder($subOrder);

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        Log::warning('🚨 Branch\OrderController::reject CALLED', [
            'sub_order_id' => $subOrder->id,
            'sub_order_number' => $subOrder->sub_order_number,
            'status' => $subOrder->status,
            'reason' => $request->reason,
        ]);

        // ✅ التحقق من الحالة
    //    if ($subOrder->status !== 'pending') {
       //     Log::warning('❌ Reject: SubOrder not pending', ['status' => $subOrder->status]);
          //  return back()->with('error', 'لا يمكن رفض الطلب في حالته الحالية');
     //   }

        // ✅ التحقق من المهلة (30 دقيقة)
        //if ($subOrder->created_at->diffInMinutes(now()) > 30) {
        //    Log::warning('❌ Reject: Time expired');
        //    return back()->with('error', 'انتهت مهلة الرفض (30 دقيقة)');
      //  }

        try {
            Log::warning('✅ Calling OrderService::branchRejectSubOrder...', ['sub_order_id' => $subOrder->id]);

            $this->orderService->branchRejectSubOrder($subOrder, $request->reason);

            Log::warning('✅ Reject completed successfully', ['sub_order_id' => $subOrder->id]);

            return back()->with('success', 'تم رفض الطلب وإرجاع المبلغ للعميل ✅');

        } catch (\Throwable $e) {
            Log::error('❌ Reject FAILED', [
                'sub_order_id' => $subOrder->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'فشل رفض الطلب: ' . $e->getMessage());
        }
    }
 
    /**
     * ✅ إلغاء الطلب الفرعي من الفرع (بعد التأكيد)
     *
     * يختلف عن reject: يُستخدم بعد أن يصبح الطلب confirmed أو processing.
     */
    public function cancel(Request $request, SubOrder $subOrder): RedirectResponse
    {
        $this->authorizeSubOrder($subOrder);

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        Log::warning('🚨 Branch\OrderController::cancel CALLED', [
            'sub_order_id' => $subOrder->id,
            'sub_order_number' => $subOrder->sub_order_number,
            'status' => $subOrder->status,
            'reason' => $request->reason,
        ]);

        // ✅ التحقق من الحالة
        $cancellableStates = ['confirmed', 'processing'];
        if (!in_array($subOrder->status, $cancellableStates)) {
            Log::warning('❌ Cancel: Not cancellable', ['status' => $subOrder->status]);
            return back()->with('error', "لا يمكن إلغاء الطلب في حالته الحالية ({$subOrder->status})");
        }

        try {
            Log::warning('✅ Calling OrderService::handleBranchCancellation...', ['sub_order_id' => $subOrder->id]);

            $this->orderService->handleBranchCancellation($subOrder, $request->reason);

            Log::warning('✅ Cancel completed successfully', ['sub_order_id' => $subOrder->id]);

            return back()->with('success', 'تم إلغاء الطلب وإرجاع المبلغ للعميل ✅');

        } catch (\Throwable $e) {
            Log::error('❌ Cancel FAILED', [
                'sub_order_id' => $subOrder->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'فشل إلغاء الطلب: ' . $e->getMessage());
        }
    }

    /**
     * توليد فاتورة.
     */
    public function invoice(SubOrder $subOrder): RedirectResponse
    {
        $this->authorizeSubOrder($subOrder);

        try {
            $document = $this->orderService->generateInvoice($subOrder);
            return redirect($document->file_url);
        } catch (\Throwable $e) {
            Log::error('❌ Invoice FAILED', [
                'sub_order_id' => $subOrder->id,
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', 'فشل توليد الفاتورة: ' . $e->getMessage());
        }
    }

    /**
     * تصدير طلبات الفرع CSV.
     */
    public function export(Request $request)
    {
        $branch = auth()->user()->branch;
        if (!$branch) {
            abort(403);
        }

        $subOrders = SubOrder::with(['order.customer.user'])
            ->where('branch_id', $branch->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->get();

        $filename = 'branch-orders-' . now()->format('Y-m-d-His') . '.csv';
        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $columns = ['رقم الطلب الفرعي', 'العميل', 'الإجمالي', 'الحالة', 'تاريخ'];

        $callback = function () use ($subOrders, $columns) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // BOM للعربية
            fputcsv($file, $columns);

            foreach ($subOrders as $subOrder) {
                fputcsv($file, [
                    $subOrder->sub_order_number,
                    $subOrder->order->customer->user->full_name ?? '',
                    $subOrder->grand_total,
                    $subOrder->status,
                    $subOrder->created_at->format('Y-m-d H:i'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * ✅ التحقق من ملكية الطلب الفرعي للفرع الحالي
     */
    protected function authorizeSubOrder(SubOrder $subOrder): void
    {
        $branch = auth()->user()->branch;

        if (!$branch) {
            abort(403, 'حساب فرع غير موجود');
        }

        if ($subOrder->branch_id !== $branch->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا الطلب');
        }
    }
}