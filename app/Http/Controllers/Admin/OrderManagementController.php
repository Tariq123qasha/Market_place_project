<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SubOrder;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class OrderManagementController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * عرض جميع الطلبات مع فلترة متقدمة.
     */
   public function index(Request $request)
{
    // 1. بناء الاستعلام (مع Eager Loading لمنع N+1)
    $query = Order::with(['customer.user', 'subOrders.branch.store'])
        ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
        ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
        ->when($request->filled('date_from'), fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
        ->when($request->filled('date_to'), fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
        ->when($request->filled('branch_id'), fn($q) => $q->whereHas('subOrders', fn($sq) => $sq->where('branch_id', $request->branch_id)))
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->search);
            $q->where(function ($sq) use ($search) {
                $sq->where('order_number', 'like', "%{$search}%")
                   ->orWhereHas('customer.user', fn($u) => $u->where('email', 'like', "%{$search}%")
                       ->orWhere('first_name', 'like', "%{$search}%")
                       ->orWhere('last_name', 'like', "%{$search}%"));
            });
        });

    $orders = (clone $query)->latest()->paginate(20)->withQueryString();

    // 2. الإحصائيات (استعلام واحد)
    $statsRow = (clone $query)->reorder()->selectRaw("
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending_payment,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        COALESCE(SUM(grand_total), 0) as revenue
    ")->first();

    $stats = [
        'total'           => (int) ($statsRow->total ?? 0),
        'pending_payment' => (int) ($statsRow->pending_payment ?? 0),
        'processing'      => (int) ($statsRow->processing ?? 0),
        'delivered'       => (int) ($statsRow->delivered ?? 0),
        'revenue'         => (float) ($statsRow->revenue ?? 0),
    ];

    // 3. المخططات
    $statusMap = [
        'pending_payment' => ['label' => 'بانتظار الدفع', 'color' => '#f59e0b'],
        'confirmed'       => ['label' => 'مؤكد',          'color' => '#3b82f6'],
        'processing'      => ['label' => 'قيد التجهيز',   'color' => '#6366f1'],
        'shipped'         => ['label' => 'تم الشحن',      'color' => '#8b5cf6'],
        'delivered'       => ['label' => 'تم التسليم',    'color' => '#10b981'],
        'cancelled'       => ['label' => 'ملغي',          'color' => '#f43f5e'],
    ];

    $statusCounts = (clone $query)->reorder()
        ->selectRaw('status, count(*) as count')
        ->groupBy('status')
        ->pluck('count', 'status');

    $statusChart = collect($statusMap)->map(fn($meta, $key) => [
        'name'      => $meta['label'],
        'value'     => (int) ($statusCounts[$key] ?? 0),
        'itemStyle' => ['color' => $meta['color']],
    ])->filter(fn($item) => $item['value'] > 0)->values()->toArray();

    $paymentChart = [
        ['name' => 'مدفوع', 'value' => (clone $query)->where('payment_status', 'paid')->count(),    'itemStyle' => ['color' => '#10b981']],
        ['name' => 'معلق',  'value' => (clone $query)->where('payment_status', 'pending')->count(), 'itemStyle' => ['color' => '#f59e0b']],
        ['name' => 'فاشل',  'value' => (clone $query)->where('payment_status', 'failed')->count(),  'itemStyle' => ['color' => '#f43f5e']],
    ];

    $chartData = ['status' => $statusChart, 'payment' => $paymentChart];

    // 4. الفلاتر
    $searchableBranches = \App\Models\Branch::with('store')->get()
        ->map(fn($b) => ['id' => (string) $b->id, 'name' => $b->store?->name ?? 'فرع #'.$b->id])
        ->toArray();

    // 5. AJAX
    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'      => view('admin.orders._table', compact('orders'))->render(),
            'stats'     => $stats,
            'chartData' => $chartData,
        ]);
    }

    return view('admin.orders.index', compact('orders', 'stats', 'chartData', 'searchableBranches'));
}

public function cancel(Request $request, Order $order)
{
    $request->validate(['reason' => ['required', 'string', 'max:500']]);

    try {
        $this->orderService->cancelOrder($order, $request->reason);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم إلغاء الطلب بنجاح']);
        }
        return back()->with('success', 'تم إلغاء الطلب');
    } catch (\Exception $e) {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    /**
     * عرض تفاصيل طلب.
     */
   public function show(Order $order): View
{
    $order->load([
        'customer.user',
        'subOrders.items.product.images', 
        'subOrders.branch.user',
        'subOrders.store',
        'subOrders.shipments', // شحنات الفروع
        'statusHistory.changedBy',
        'shippingAddress',
        'billingAddress',
        'documents',
        'transactions' => fn($q) => $q->latest(), // المعاملات المالية
        'payment'
    ]);

    return view('admin.orders.show', compact('order'));
}

    /**
     * تغيير حالة الطلب الرئيسي مع مزامنة الطلبات الفرعية.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:confirmed,processing,shipped,delivered,cancelled'],
            'admin_notes' => ['nullable', 'string'],
        ]);

        try {
            DB::transaction(function () use ($request, $order) {
                $newStatus = $request->status;

                // تحديث جميع الطلبات الفرعية غير الملغاة
                foreach ($order->subOrders as $subOrder) {
                    if (!in_array($subOrder->status, ['cancelled', 'delivered'])) {
                        $this->orderService->updateSubOrderStatus($subOrder, $newStatus, $request->admin_notes);
                    }
                }

                $order->update([
                    'status' => $newStatus,
                    'admin_notes' => $request->admin_notes ?: $order->admin_notes,
                ]);
            });

            return back()->with('success', 'تم تحديث حالة الطلب');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إلغاء طلب مع سبب.
     */
 

    /**
     * توليد فاتورة لطلب فرعي.
     */
    public function invoice(SubOrder $subOrder): RedirectResponse
    {
        try {
            $document = $this->orderService->generateInvoice($subOrder);
            return redirect($document->file_url);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تصدير الطلبات CSV.
     */
    public function export(Request $request): RedirectResponse
    {
        $orders = Order::with('customer.user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->get();

        $filename = 'orders-' . now()->format('Y-m-d-His') . '.csv';
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0",
        ];

        $columns = ['رقم الطلب', 'العميل', 'الإجمالي', 'الحالة', 'حالة الدفع', 'تاريخ'];

        $callback = function () use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->customer->user->full_name ?? '',
                    $order->grand_total,
                    $order->status,
                    $order->payment_status,
                    $order->created_at->format('Y-m-d H:i'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * عرض صفحة تعديل طلب (إطار أساسي).
     */
    public function update(Request $request, Order $order): RedirectResponse
{
    $request->validate([
        'items' => 'nullable|array',
        'items.*.quantity' => 'required|integer|min:1',
        'items.*.unit_price' => 'required|numeric|min:0',
        'admin_notes' => 'nullable|string',
    ]);

    DB::transaction(function () use ($request, $order) {
        // تحديث الكميات والأسعار
        if ($request->has('items')) {
            foreach ($request->items as $itemId => $data) {
                $item = OrderItem::find($itemId);
                if ($item && $item->order_id === $order->id) {
                    $item->update([
                        'quantity' => $data['quantity'],
                        'unit_price' => $data['unit_price'],
                        'total_price' => $data['quantity'] * $data['unit_price'],
                        'line_total' => $data['quantity'] * $data['unit_price'] + $item->tax_amount - $item->discount_amount,
                    ]);
                }
            }
        }

        // تحديث الملاحظات
        $order->update([
            'admin_notes' => $request->admin_notes ?: $order->admin_notes,
        ]);

        // إعادة حساب إجماليات الطلب والطلبات الفرعية
        foreach ($order->subOrders as $subOrder) {
            $subOrder->update([
                'subtotal' => $subOrder->items->sum('total_price'),
                'grand_total' => $subOrder->items->sum('line_total') + $subOrder->shipping_total - $subOrder->discount_total,
            ]);
        }

        $order->update([
            'subtotal' => $order->subOrders->sum('subtotal'),
            'grand_total' => $order->subOrders->sum('grand_total'),
        ]);
    });

    return redirect()->route('admin.orders.edit', $order)->with('success', 'تم تحديث الطلب بنجاح');
}

   
}