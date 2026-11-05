<?php

namespace App\Notifications;

use App\Models\ReviewReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReviewReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected ReviewReply $reply) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $replierName = $this->reply->replier_type === 'branch'
            ? 'الفرع'
            : 'المشرف';

        return [
            'type' => 'review_reply',
            'title' => 'رد على مراجعتك 💬',
            'body' => "رد {$replierName} على مراجعتك لمنتج {$this->reply->review->product->name}",
            'review_id' => $this->reply->review_id,
            'reply_id' => $this->reply->id,
            'url' => route('products.show', $this->reply->review->product),
        ];
    }
}