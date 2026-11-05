<?php

namespace App\Listeners;

use App\Events\ReviewCreated;
use App\Events\ReviewReplyAdded;
use App\Notifications\NewReviewNotification;
use App\Notifications\ReviewReplyNotification;
use Illuminate\Support\Facades\Log;

class SendReviewNotifications
{
    public function handle($event): void
    {
        Log::info('Review notification listener called', ['event' => get_class($event)]);

        try {
            if ($event instanceof ReviewCreated) {
                $this->handleReviewCreated($event);
            } elseif ($event instanceof ReviewReplyAdded) {
                $this->handleReplyAdded($event);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send review notification: ' . $e->getMessage());
        }
    }

    protected function handleReviewCreated(ReviewCreated $event): void
    {
        $review = $event->review;
        $branchUser = $review->product?->branch?->user;

        if ($branchUser) {
            $branchUser->notify(new NewReviewNotification($review));
        }
    }

    protected function handleReplyAdded(ReviewReplyAdded $event): void
    {
        $reply = $event->reply;
        $customerUser = $reply->review?->customer?->user;

        if ($customerUser) {
            $customerUser->notify(new ReviewReplyNotification($reply));
        }
    }
}