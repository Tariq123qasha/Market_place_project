<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Review $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_review',
            'title' => 'مراجعة جديدة ⭐',
            'body' => "أضاف {$this->review->customer->user->full_name} تقييم {$this->review->rating} نجوم على {$this->review->product->name}",
            'review_id' => $this->review->id,
            'product_id' => $this->review->product_id,
            'url' => route('products.show', $this->review->product),
        ];
    }
}