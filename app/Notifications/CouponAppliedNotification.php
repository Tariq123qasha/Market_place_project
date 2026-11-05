<?php

namespace App\Notifications;

use App\Models\Promotion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CouponAppliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Promotion $promotion) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'coupon_applied',
            'title' => 'تم تطبيق الكوبون 🎉',
            'body' => "تم تطبيق كوبون {$this->promotion->code} على سلة التسوق",
            'promotion_id' => $this->promotion->id,
        ];
    }
}