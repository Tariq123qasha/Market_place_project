<?php

namespace App\Notifications;

use App\Models\BranchSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionPaymentFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BranchSubscription $subscription)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('فشل دفع الاشتراك ⚠️')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تعذر تحصيل رسوم اشتراكك: ' . $this->subscription->plan->name)
            ->line('المبلغ المستحق: ' . number_format($this->subscription->plan->price, 2) . ' ريال')
            ->line('يرجى شحن محفظتك لتفادي تعطيل متجرك.')
            ->action('شحن المحفظة', route('wallet.deposit'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'فشل دفع الاشتراك ⚠️',
            'body' => 'يرجى شحن محفظتك لتفادي تعطيل متجرك.',
            'action_url' => route('wallet.deposit'),
            'type' => 'subscription_payment_failed',
            'amount' => $this->subscription->plan->price,
        ];
    }
}