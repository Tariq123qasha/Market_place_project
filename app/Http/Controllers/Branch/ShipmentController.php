<?php
namespace App\Http\Controllers\Branch;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShippingCarrier;
use App\Models\SubOrder;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\OrderItem;
class ShipmentController extends Controller
{
    public function __construct(protected ShippingService $shippingService) {}

    /**
     * عرض شحنات الفرع
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;
        $shipments = Shipment::where('branch_id', $branch->id)
            ->with(['subOrder.order', 'carrier'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15);

        return view('branch.shipments.index', compact('shipments'));
    }

    /**
     * عرض تفاصيل شحنة
     */
    public function show(Shipment $shipment): View
    {
        $this->authorizeshipment($shipment);
        $shipment->load(['subOrder.items', 'items.orderItem', 'trackingEvents', 'carrier']);

        return view('branch.shipments.show', compact('shipment'));
    }

    /**
     * عرض صفحة إنشاء شحنة لطلب فرعي
     */
    public function create(SubOrder $subOrder): View
    {
        $this->authorizeSubOrder($subOrder);
        $carriers = ShippingCarrier::active()->get();
        $subOrder->load('items.product');

        return view('branch.shipments.create', compact('subOrder', 'carriers'));
    }

    /**
     * حفظ شحنة جديدة
     */
 public function store(Request $request, SubOrder $subOrder): RedirectResponse
{
    $this->authorizeSubOrder($subOrder);

    $validated = $request->validate([
        'carrier_id' => ['nullable', 'exists:shipping_carriers,id'],
        'shipping_method_name' => ['required', 'string', 'max:150'],
        'shipping_cost' => ['required', 'numeric', 'min:0'],
        'tracking_number' => ['nullable', 'string', 'max:100'],
        'tracking_url' => ['nullable', 'url'],
        'items' => ['nullable', 'array'],
        'items.*' => ['integer', 'exists:order_items,id'],
        'quantities' => ['nullable', 'array'],
        'quantities.*' => ['integer', 'min:1'],
    ]);

    $itemsToShip = [];

    if (!empty($validated['items'])) {
        foreach ($validated['items'] as $index => $orderItemId) {
            // ✅ إذا تم إرسال كمية صحيحة، استخدمها، وإلا استخدم كمية الطلب الأصلية
            $quantity = $validated['quantities'][$index] ?? null;

            if (!$quantity) {
                $orderItem = OrderItem::find($orderItemId);
                $quantity = $orderItem?->quantity ?? 1;
            }

            $itemsToShip[$orderItemId] = $quantity;
        }
    }

    try {
        $shipment = $this->shippingService->createShipment(
            $subOrder,
            $validated['carrier_id'],
            $validated['shipping_method_name'],
            $validated['shipping_cost'],
            $itemsToShip,
            $validated['tracking_number'] ?? null,
            $validated['tracking_url'] ?? null
        );

        return redirect()->route('branch.shipments.show', $shipment)
            ->with('success', 'تم إنشاء الشحنة بنجاح');
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}

    /**
     * تحديث حالة الشحنة يدوياً
     */
    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorizeshipment($shipment);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,label_created,picked_up,in_transit,out_for_delivery,delivered,failed_delivery,returned,cancelled'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->shippingService->updateShipmentStatus($shipment, $validated['status'], $validated['note'] ?? null);
            return back()->with('success', 'تم تحديث حالة الشحنة');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تحديث التتبع من API
     */
    public function syncTracking(Shipment $shipment): RedirectResponse
    {
        $this->authorizeshipment($shipment);

        try {
            $this->shippingService->syncTrackingFromCarrier($shipment);
            return back()->with('success', 'تم تحديث التتبع');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function authorizeshipment(Shipment $shipment): void
    {
        if ($shipment->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }
    }

    private function authorizeSubOrder(SubOrder $subOrder): void
    {
        if ($subOrder->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }
    }
}