<?php
// app/Http/Controllers/Customer/ShipmentController.php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    /**
     * عرض تتبع شحنة
     */
    public function track(Shipment $shipment): View
    {
        // التحقق من أن العميل هو صاحب الطلب
        if ($shipment->order->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        $shipment->load(['trackingEvents', 'carrier', 'order.subOrders']);

        return view('customer.shipments.track', compact('shipment'));
    }
}