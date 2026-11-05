<?php

namespace App\Notifications;

use App\Models\BranchAdPurchase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class BranchAdPackagePurchased extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BranchAdPurchase $purchase) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => '🎉 تم شراء باقة إعلانية',
            'message' => "تم شراء باقة {$this->purchase->package->name} بنجاح، وتفعيلها حتى {$this->purchase->expires_at->format('Y-m-d')}",
            'action_url' => route('branch.advertising.my-ads'),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم شراء باقة إعلانية')
            ->line("مرحباً {$notifiable->full_name}،")
            ->line("تم خصم مبلغ {$this->purchase->amount} ر.س من محفظتك لشراء باقة {$this->purchase->package->name}.")
            ->action('عرض مشترياتي', route('branch.advertising.my-ads'))
            ->line('شكراً لاستخدامك منصتنا!');
    }
}