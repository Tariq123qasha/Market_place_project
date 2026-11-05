<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use App\Events\PaymentFailed;
use App\Notifications\PaymentSuccessNotification;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\BranchNewOrderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendPaymentNotification implements ShouldQueue
{
    public $tries = 3;
    public $timeout = 60;

    public function handle($event): void
    {
        Log::info('SendPaymentNotification handle called', ['event' => get_class($event)]);

        if ($event instanceof PaymentCompleted) {
            $this->handlePaymentCompleted($event);
        } elseif ($event instanceof PaymentFailed) {
            $this->handlePaymentFailed($event);
        }
    }

    protected function handlePaymentCompleted(PaymentCompleted $event): void
    {
        $transaction = $event->transaction;
        $order = $transaction->order;
        $customerUser = $order->customer->user;

        // إشعار العميل
        $customerUser->notify(new PaymentSuccessNotification($transaction));

        // إشعارات الفروع
        foreach ($order->subOrders as $subOrder) {
            $branchUser = $subOrder->branch->user;
            $branchUser->notify(new BranchNewOrderNotification($subOrder));
        }

        Log::info('Payment notifications sent', [
            'order_id' => $order->id,
            'customer' => $customerUser->id,
            'branch_count' => $order->subOrders->count(),
        ]);
    }

    protected function handlePaymentFailed(PaymentFailed $event): void
    {
        $transaction = $event->transaction;
        $customerUser = $transaction->order->customer->user;

        $customerUser->notify(new PaymentFailedNotification($transaction));
    }
}