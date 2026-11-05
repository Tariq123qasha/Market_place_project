<?php
// app/Notifications/PaymentSuccessNotification.php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentSuccessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Transaction $transaction
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->transaction->order;

        return (new MailMessage)
            ->subject('تم الدفع بنجاح - ' . config('app.name'))
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تمت عملية الدفع بنجاح.')
            ->line('رقم الطلب: ' . $order->order_number)
            ->line('المبلغ: ' . number_format($this->transaction->amount, 2) . ' ' . $this->transaction->currency)
            ->line('طريقة الدفع: ' . $this->transaction->payment_method)
            ->action('عرض الطلب', url('/orders/' . $order->id))
            ->line('شكراً لتسوقك معنا!')
            ->salutation('مع تحيات فريق ' . config('app.name'));
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'payment_success',
            'title' => 'تم الدفع بنجاح 🎉',
            'body' => 'تم دفع مبلغ ' . number_format($this->transaction->amount, 2) . ' ريال للطلب #' . $this->transaction->order->order_number,
            'transaction_id' => $this->transaction->transaction_id,
            'order_id' => $this->transaction->order_id,
        ];
    }
}