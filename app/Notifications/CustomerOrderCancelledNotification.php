<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerOrderCancelledNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SubOrder $subOrder,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم إلغاء جزء من طلبك')
            ->greeting('مرحباً ' . ($notifiable->first_name ?? '') . '!')
            ->line('نأسف لإبلاغك أنه تم إلغاء طلب فرعي من طلبك.')
            ->line('رقم الطلب الفرعي: ' . $this->subOrder->sub_order_number)
            ->line('السبب: ' . $this->reason)
            ->line('سيتم استرداد المبلغ إلى حسابك خلال 3-5 أيام عمل.')
            ->action('عرض الطلب', route('orders.show', $this->subOrder->order_id))
            ->line('شكراً لتفهمك!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'customer_order_cancelled',
            'sub_order_id' => $this->subOrder->id,
            'order_id' => $this->subOrder->order_id,
            'reason' => $this->reason,
            'title' => 'تم إلغاء جزء من طلبك',
            'body' => "تم إلغاء #{$this->subOrder->sub_order_number}. السبب: {$this->reason}",
            'action_url' => route('orders.show', $this->subOrder->order_id),
        ];
    }
}