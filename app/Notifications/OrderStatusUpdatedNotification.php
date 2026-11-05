<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected SubOrder $subOrder,
        protected string $newStatus
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $statusLabels = [
            'confirmed' => 'تم تأكيد طلبك ✅',
            'processing' => 'جارٍ تجهيز طلبك ⏳',
            'shipped' => 'تم شحن طلبك 📦',
            'delivered' => 'تم تسليم طلبك 🎉',
            'cancelled' => 'تم إلغاء الطلب ❌',
            'returned' => 'تم إرجاع الطلب ↩️',
        ];

        $title = $statusLabels[$this->newStatus] ?? 'تحديث حالة الطلب';
        $body = 'الطلب #' . $this->subOrder->sub_order_number . ' - ' . ($statusLabels[$this->newStatus] ?? $this->newStatus);

        return [
            'type' => 'order_status_' . $this->newStatus,
            'title' => $title,
            'body' => $body,
            'sub_order_id' => $this->subOrder->id,
            'order_id' => $this->subOrder->order_id,
            'url' => route('orders.show', $this->subOrder->order),
        ];
    }
}