<?php

namespace App\Notifications;

use App\Models\BranchEarning;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EarningsAvailableNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BranchEarning $earning)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('أرباحك متاحة للسحب 💰')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('أصبحت أرباح الطلب رقم #' . $this->earning->sub_order_id . ' متاحة للسحب.')
            ->line('المبلغ: ' . number_format($this->earning->earning_amount, 2) . ' ريال')
            ->action('عرض المحفظة', route('wallet.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'أرباح متاحة 💰',
            'body' => 'أرباح الطلب #' . $this->earning->sub_order_id . ' أصبحت متاحة للسحب.',
            'action_url' => route('wallet.index'),
            'type' => 'earnings_available',
            'amount' => $this->earning->earning_amount,
        ];
    }
}