<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Models\ReviewReminder;
use App\Notifications\ReviewReminderNotification;
use Illuminate\Console\Command;

class SendReviewReminders extends Command
{
    protected $signature = 'reviews:send-reminders';
    protected $description = 'إرسال تذكيرات التقييم للعملاء';

    public function handle(): int
    {
        $items = OrderItem::whereHas('subOrder', function ($q) {
                $q->where('status', 'delivered')
                  ->where('delivered_at', '>=', now()->subDays(30))
                  ->where('delivered_at', '<', now()->subDays(3));
            })
            ->whereDoesntHave('review')
            ->get();

        foreach ($items as $item) {
            $reminder = ReviewReminder::firstOrCreate([
                'order_item_id' => $item->id,
                'customer_id' => $item->subOrder->order->customer_id,
                'product_id' => $item->product_id,
            ]);

            if ($reminder->reminder_count < 3) {
                $customer = $reminder->customer;
                if ($customer && $customer->user) {
                    $customer->user->notify(new ReviewReminderNotification($item));
                }

                $reminder->increment('reminder_count');
                $reminder->update(['last_reminder_at' => now()]);
            }
        }

        $this->info("تم إرسال تذكيرات لـ {$items->count()} منتج");

        return self::SUCCESS;
    }
}