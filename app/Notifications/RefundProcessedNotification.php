<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RefundProcessedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public Transaction $refundTransaction,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم استرداد المبلغ لطلبك #' . $this->order->order_number)
            ->greeting('مرحباً ' . ($notifiable->first_name ?? '') . '!')
            ->line('تم استرداد مبلغ طلبك بنجاح.')
            ->line('رقم الطلب: ' . $this->order->order_number)
            ->line('المبلغ المُسترد: ' . number_format($this->refundTransaction->amount, 2) . ' ' . $this->refundTransaction->currency)
            ->action('عرض الطلب', route('orders.show', $this->order))
            ->line('شكراً لك!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'refund_processed',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'amount' => (float) $this->refundTransaction->amount,
            'currency' => $this->refundTransaction->currency,
            'title' => 'تم استرداد المبلغ ✅',
            'body' => "تم استرداد {$this->refundTransaction->amount} {$this->refundTransaction->currency} للطلب #{$this->order->order_number}",
            'action_url' => route('orders.show', $this->order),
        ];
    }
}