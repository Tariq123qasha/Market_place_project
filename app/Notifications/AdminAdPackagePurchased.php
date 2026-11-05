<?php

namespace App\Notifications;

use App\Models\BranchAdPurchase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class AdminAdPackagePurchased extends Notification implements ShouldQueue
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
            'title' => '💰 عملية شراء باقة إعلانية',
            'message' => "الفرع {$this->purchase->branch->user->full_name} اشترى باقة {$this->purchase->package->name} بقيمة {$this->purchase->amount} ر.س",
            'action_url' => route('admin.advertising.packages.show', $this->purchase->package_id),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('شراء باقة إعلانية جديدة')
            ->line('تم شراء باقة إعلانية جديدة.')
            ->line("الفرع: {$this->purchase->branch->user->full_name}")
            ->line("الباقة: {$this->purchase->package->name}")
            ->line("المبلغ: {$this->purchase->amount} ر.س")
            ->action('عرض التفاصيل', route('admin.advertising.packages.show', $this->purchase->package_id));
    }
}