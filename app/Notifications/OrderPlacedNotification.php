<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'order_placed',
            'title' => 'تم استلام طلبك 🛒',
            'body' => 'طلبك #' . $this->order->order_number . ' قيد المراجعة الآن.',
            'order_id' => $this->order->id,
            'url' => route('orders.show', $this->order),
        ];
    }
}