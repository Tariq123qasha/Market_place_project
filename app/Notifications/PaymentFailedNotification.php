<?php
// app/Notifications/PaymentFailedNotification.php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Transaction $transaction
    ) {}

    public function via(object $notifiable): array
    {
        return [database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->transaction->order;

        return (new MailMessage)
            ->subject('فشل الدفع - ' . config('app.name'))
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('عذراً، لم تتم عملية الدفع بنجاح.')
            ->line('رقم الطلب: ' . $order->order_number)
            ->line('المبلغ: ' . number_format($this->transaction->amount, 2) . ' ' . $this->transaction->currency)
            ->line('السبب: ' . ($this->transaction->gateway_message ?? 'غير معروف'))
            ->action('المحاولة مرة أخرى', url('/payment/' . $order->id))
            ->line('إذا استمرت المشكلة، يرجى التواصل مع خدمة العملاء.')
            ->salutation('مع تحيات فريق ' . config('app.name'));
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'payment_failed',
            'title' => 'فشل الدفع ❌',
            'body' => 'لم تتم عملية الدفع للطلب #' . $this->transaction->order->order_number,
            'transaction_id' => $this->transaction->transaction_id,
            'order_id' => $this->transaction->order_id,
        ];
    }
}  