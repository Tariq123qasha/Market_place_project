<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductOrderStatistics
{
    /**
     * حساب إحصائيات الطلبات والمبيعات لمجموعة من المنتجات.
     *
     * orders_count:
     * عدد الطلبات المختلفة التي تضمنت المنتج.
     *
     * delivered_orders_count:
     * عدد الطلبات المختلفة التي تم تسليم المنتج فيها.
     *
     * sold_quantity:
     * مجموع القطع التي تم تسليمها بنجاح.
     */
    public function get(Collection|array $productIds): Collection
    {
        $productIds = collect($productIds)
            ->filter()
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $validSubOrderStatuses = [
            'pending',
            'confirmed',
            'processing',
            'shipped',
            'delivered',
        ];

        $validItemStatuses = [
            'pending',
            'confirmed',
            'shipped',
            'delivered',
        ];

        return DB::table('order_items')
            ->join(
                'sub_orders',
                'sub_orders.id',
                '=',
                'order_items.sub_order_id'
            )
            ->join(
                'orders',
                'orders.id',
                '=',
                'order_items.order_id'
            )

            ->whereIn('order_items.product_id', $productIds)

            // استبعاد الطلبات المحذوفة حذفاً ناعماً
            ->whereNull('orders.deleted_at')

            // استبعاد الطلبات غير المؤكدة والملغاة والمرتجعة والمستردة
            ->whereNotIn('orders.status', [
                'pending_payment',
                'cancelled',
                'returned',
                'refunded',
            ])

            // الحالات المقبولة للطلب الفرعي
            ->whereIn('sub_orders.status', $validSubOrderStatuses)

            // استبعاد المنتجات المرتجعة والمستردة
            ->whereIn('order_items.status', $validItemStatuses)

            ->select('order_items.product_id')

            // عدد الطلبات الرئيسية المختلفة التي تضمنت المنتج
            ->selectRaw('
                COUNT(DISTINCT orders.id) AS orders_count
            ')

            // عدد الطلبات التي تم تسليم المنتج فيها
            ->selectRaw("
                COUNT(
                    DISTINCT CASE
                        WHEN sub_orders.status = 'delivered'
                         AND order_items.status = 'delivered'
                        THEN orders.id
                    END
                ) AS delivered_orders_count
            ")

            // إجمالي القطع التي تم تسليمها
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN sub_orders.status = 'delivered'
                             AND order_items.status = 'delivered'
                            THEN order_items.quantity
                            ELSE 0
                        END
                    ),
                    0
                ) AS sold_quantity
            ")

            ->groupBy('order_items.product_id')
            ->get()
            ->keyBy('product_id');
    }
    /**
 * ✅ عدد الطلبات الفريدة (بدون مضاعفة) لكل المنتجات الممررة.
 */
public function getUniqueOrdersCount(Collection|array $productIds): int
{
    $productIds = collect($productIds)->filter()->unique()->values();
    if ($productIds->isEmpty()) {
        return 0;
    }

    return (int) DB::table('order_items')
        ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
        ->join('orders',     'orders.id',     '=', 'order_items.order_id')
        ->whereIn('order_items.product_id', $productIds)
        ->whereNull('orders.deleted_at')
        ->whereNotIn('orders.status', ['pending_payment', 'cancelled', 'returned', 'refunded'])
        ->whereIn('sub_orders.status', ['pending', 'confirmed', 'processing', 'shipped', 'delivered'])
        ->whereIn('order_items.status', ['pending', 'confirmed', 'shipped', 'delivered'])
        ->distinct('orders.id')
        ->count('orders.id');
}

/**
 * ✅ عدد الطلبات المُسلَّمة الفريدة.
 */
public function getUniqueDeliveredOrdersCount(Collection|array $productIds): int
{
    $productIds = collect($productIds)->filter()->unique()->values();
    if ($productIds->isEmpty()) {
        return 0;
    }

    return (int) DB::table('order_items')
        ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
        ->join('orders',     'orders.id',     '=', 'order_items.order_id')
        ->whereIn('order_items.product_id', $productIds)
        ->whereNull('orders.deleted_at')
        ->whereNotIn('orders.status', ['pending_payment', 'cancelled', 'returned', 'refunded'])
        ->where('sub_orders.status', 'delivered')
        ->where('order_items.status', 'delivered')
        ->distinct('orders.id')
        ->count('orders.id');
}
}