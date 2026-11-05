<?php

namespace App\Notifications;

use App\Models\WithdrawalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WithdrawalRequestedNotification extends Notification implements ShouldQueue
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
            ->subject('تم استلام طلب السحب 📤')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم استلام طلب السحب رقم ' . $this->withdrawal->withdrawal_number)
            ->line('المبلغ: ' . number_format($this->withdrawal->amount, 2) . ' ريال')
            ->line('سنقوم بمراجعة طلبك وإشعارك عند اكتمال المعالجة.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'تم استلام طلب السحب 📤',
            'body' => 'طلب السحب رقم ' . $this->withdrawal->withdrawal_number . ' قيد المراجعة.',
            'action_url' => route('wallet.index'),
            'type' => 'withdrawal_requested',
            'amount' => $this->withdrawal->amount,
        ];
    }
}