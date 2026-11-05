<?php

namespace App\Services\Navigation;

use App\Models\Cart;
use App\Models\Compare;
use App\Models\Conversation;
use App\Models\DeliveryTask;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NavigationDataService
{
    public function getCounts(): array
    {
        $key = auth()->check()
            ? 'nav.counts.u' . auth()->id()
            : 'nav.counts.g' . session()->getId();

        return Cache::remember($key, 60, fn () => $this->build());
    }

    protected function build(): array
    {
        $c = array_fill_keys(
            ['cart', 'wishlist', 'compare', 'messages', 'unread', 'shipments'],
            0
        );

        if (! auth()->check()) {
            $c['cart'] = (int) (Cart::where('session_id', session()->getId())
                ->value('total_quantity') ?? 0);
            return $c;
        }

        $user = auth()->user();

        $c['cart']   = (int) (Cart::where('user_id', $user->id)->value('total_quantity') ?? 0);
        $c['unread'] = (int) $user->unreadNotifications()->count();

        if ($user->customer) {
            $customerId = $user->customer->id;

            // ✅ استعلام واحد لكل العدادات
            $stats = DB::selectOne("
                SELECT
                    (SELECT COALESCE(items_count, 0) FROM wishlists
                     WHERE customer_id = ? AND is_default = 1 LIMIT 1) AS wishlist,
                    (SELECT COALESCE(items_count, 0) FROM compares
                     WHERE customer_id = ? LIMIT 1) AS compare_count,
                    (SELECT COALESCE(SUM(unread_count_customer), 0) FROM conversations
                     WHERE customer_id = ?) AS messages,
                    (SELECT COUNT(*) FROM delivery_tasks dt
                     INNER JOIN orders o ON o.id = dt.order_id
                     WHERE o.customer_id = ?
                       AND dt.status NOT IN ('delivered','returned_to_origin','cancelled')) AS shipments
            ", [$customerId, $customerId, $customerId, $customerId]);

            if ($stats) {
                $c['wishlist']  = (int) $stats->wishlist;
                $c['compare']   = (int) $stats->compare_count;
                $c['messages']  = (int) $stats->messages;
                $c['shipments'] = (int) $stats->shipments;
            }
        } elseif ($user->branch) {
            $c['messages'] = (int) (Conversation::where('branch_id', $user->branch->id)
                ->sum('unread_count_branch') ?? 0);
        }

        return $c;
    }

    public function invalidateForUser(int $userId): void
    {
        Cache::forget("nav.counts.u{$userId}");
    }

    public function invalidateForSession(string $sessionId): void
    {
        Cache::forget("nav.counts.g{$sessionId}");
    }
}