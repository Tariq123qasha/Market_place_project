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
    public function index(Request $request): View
    {
        $orders = Order::with(['customer.user', 'subOrders.branch.store'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->payment_status, fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->branch_id, function ($q) use ($request) {
                $q->whereHas('subOrders', fn($sq) => $sq->where('branch_id', $request->branch_id));
            })
            ->when($request->search, function ($q) use ($request) {
                $q->where('order_number', 'like', "%{$request->search}%")
                  ->orWhereHas('customer.user', fn($sq) => $sq->where('email', 'like', "%{$request->search}%"));
            })
            ->latest()
            ->paginate(20);

        $stats = [
            'total' => Order::count(),
            'pending_payment' => Order::where('status', 'pending_payment')->count(),
            'confirmed' => Order::where('status', 'confirmed')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'shipped' => Order::where('status', 'shipped')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        $branches = \App\Models\Branch::with('store')->get();

        return view('admin.orders.index', compact('orders', 'stats', 'branches'));
    }

    /**
     * عرض تفاصيل طلب.
     */
    public function show(Order $order): View
    {
        $order->load([
            'customer.user',
            'subOrders.items.product',
            'subOrders.branch.user',
            'subOrders.store',
            'subOrders.shipments',
            'statusHistory.changedBy',
            'shippingAddress',
            'documents',
            'transactions',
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
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $this->orderService->cancelOrder($order, $request->reason);
            return back()->with('success', 'تم إلغاء الطلب');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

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