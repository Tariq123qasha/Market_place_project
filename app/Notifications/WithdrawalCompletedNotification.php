<?php

namespace App\Notifications;

use App\Models\WithdrawalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WithdrawalCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public WithdrawalRequest $withdrawal)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تمت معالجة طلب السحب ✅')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم تحويل مبلغ ' . number_format($this->withdrawal->net_amount, 2) . ' ريال إلى حسابك.')
            ->line('رقم الحوالة: ' . ($this->withdrawal->external_reference ?? 'غير متوفر'))
            ->line('شكراً لاستخدامك منصتنا.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'تمت معالجة السحب ✅',
            'body' => 'تم تحويل ' . number_format($this->withdrawal->net_amount, 2) . ' ريال إلى حسابك.',
            'action_url' => route('wallet.index'),
            'type' => 'withdrawal_completed',
            'amount' => $this->withdrawal->net_amount,
        ];
    }
}