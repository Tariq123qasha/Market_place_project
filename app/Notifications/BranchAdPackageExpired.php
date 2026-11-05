<?php

namespace App\Notifications;

use App\Models\BranchAdPurchase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BranchAdPackageExpired extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BranchAdPurchase $purchase) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $type = $this->getTypeLabel();
        return [
            'title' => '⏰ انتهت باقتك الإعلانية',
            'message' => "باقة {$this->purchase->package->name} ({$type}) انتهت في {$this->purchase->expires_at->format('Y-m-d H:i')}.",
            'action_url' => route('branch.advertising.my-ads'),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $type = $this->getTypeLabel();
        return (new MailMessage)
            ->subject('انتهت باقتك الإعلانية')
            ->greeting("مرحباً {$notifiable->full_name}،")
            ->line("نود إعلامك بأن باقة **{$this->purchase->package->name}** ({$type}) قد انتهت بتاريخ {$this->purchase->expires_at->format('Y-m-d')}.")
            ->line('تم تعطيل المزايا المرتبطة بها تلقائياً.')
            ->action('تجديد الباقة', route('branch.advertising.packages'))
            ->line('جدد باقتك للحفاظ على تميز متجرك!');
    }

    /**
     * الحصول على تسمية نوع الباقة.
     */
    private function getTypeLabel(): string
    {
        return match ($this->purchase->package->type) {
            'featured_products' => 'تمييز منتجات',
            'featured_store' => 'تمييز متجر',
            'banner' => 'بانر إعلاني',
            'search_priority' => 'أولوية بحث',
            default => 'باقة إعلانية',
        };
    }
}