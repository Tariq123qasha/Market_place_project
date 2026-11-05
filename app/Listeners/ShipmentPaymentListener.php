<?php

namespace App\Listeners;

use App\Events\ShipmentDelivered;
use App\Services\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class ShipmentPaymentListener implements ShouldQueue
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * عند تسليم الشحنة - تأكيد التحصيل للدفع عند الاستلام
     */
    public function handle(ShipmentDelivered $event): void
    {
        $shipment = $event->shipment;
        $order = $shipment->order;

        // إذا كان الطلب دفع عند الاستلام ولم يتم التحصيل بعد
        if ($order->payment_method === 'cash_on_delivery' && $order->payment_status !== 'paid') {
            try {
                $this->paymentService->collectCodPayment($order);
                Log::info('COD collected after delivery', [
                    'order_id' => $order->id,
                    'shipment_id' => $shipment->id,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to collect COD after delivery', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}