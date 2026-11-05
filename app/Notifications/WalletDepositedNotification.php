<?php

namespace App\Notifications;

use App\Models\WalletTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WalletDepositedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public WalletTransaction $transaction)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم شحن محفظتك بنجاح 💰')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم إضافة مبلغ ' . number_format($this->transaction->amount, 2) . ' ريال إلى محفظتك.')
            ->line('الرصيد الحالي: ' . number_format($this->transaction->balance_after, 2) . ' ريال')
            ->action('عرض المحفظة', route('wallet.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'تم شحن المحفظة 💰',
            'body' => 'تم إضافة ' . number_format($this->transaction->amount, 2) . ' ريال إلى محفظتك.',
            'action_url' => route('wallet.index'),
            'type' => 'wallet_deposit',
            'amount' => $this->transaction->amount,
        ];
    }
}