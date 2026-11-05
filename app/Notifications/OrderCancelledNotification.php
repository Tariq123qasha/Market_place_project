<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCancelledNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SubOrder $subOrder,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم إلغاء الطلب #' . $this->subOrder->sub_order_number)
            ->greeting('مرحباً!')
            ->line('تم إلغاء الطلب التالي:')
            ->line('رقم الطلب الفرعي: ' . $this->subOrder->sub_order_number)
            ->line('السبب: ' . $this->reason)
            ->line('تم عكس العمولة والأرباح تلقائياً.')
            ->action('عرض الطلبات', route('branch.orders.index'))
            ->line('شكراً لك!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'order_cancelled',
            'sub_order_id' => $this->subOrder->id,
            'sub_order_number' => $this->subOrder->sub_order_number,
            'reason' => $this->reason,
            'title' => 'تم إلغاء الطلب ❌',
            'body' => "تم إلغاء الطلب #{$this->subOrder->sub_order_number}. السبب: {$this->reason}",
            'action_url' => route('branch.orders.index'),
        ];
    }
}