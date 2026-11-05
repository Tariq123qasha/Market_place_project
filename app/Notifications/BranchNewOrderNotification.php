<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BranchNewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected SubOrder $subOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_order',
            'title' => 'طلب جديد 🛒',
            'body' => 'لديك طلب جديد #' . $this->subOrder->sub_order_number . ' بقيمة ' . number_format($this->subOrder->grand_total, 2) . ' ريال',
            'sub_order_id' => $this->subOrder->id,
            'order_id' => $this->subOrder->order_id,
            'url' => route('branch.orders.show', $this->subOrder),
        ];
    }
}