<?php

namespace App\Notifications;

use App\Models\OrderItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReviewReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected OrderItem $orderItem) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

   public function toDatabase(object $notifiable): array
{
    // جلب المنتج للتأكد من وجوده قبل إنشاء الرابط
    $product = $this->orderItem->product;
    
    // تمرير الـ slug وليس الـ id
    $url = $product ? route('products.show', $product->slug) : route('home');

    return [
        'type' => 'review_reminder',
        'title' => 'قيّم منتجك ✍️',
        'body' => "هل أعجبك {$this->orderItem->product_name}؟ قيّمه الآن واكسب نقاط ولاء",
        'product_id' => $this->orderItem->product_id,
        'action_url' => $url, // 👈 الرابط الصحيح الآن
    ];
}
}