<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Exceptions\ShippingException;
use App\Models\InventoryTransaction;
use App\Models\OrderItem;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\SubOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShippingService
{
    /**
     * إنشاء شحنة لطلب فرعي مع ربط العناصر.
     */
public function createShipment(
    SubOrder $subOrder,
    ?int $carrierId,
    string $shippingMethodName,
    float $shippingCost,
    array $itemsToShip = [],
    ?string $trackingNumber = null,
    ?string $trackingUrl = null
): Shipment {

    // ═══ 1. التحقق من الفرع ═══
    $branch = $subOrder->branch ?? null;

    if ($branch && $branch->status !== 'active') {
        throw new ShippingException('الفرع غير نشط، لا يمكن إنشاء شحنة');
    }

    // ═══ 2. تجهيز العناصر ═══
    $items = $this->resolveItems($subOrder, $itemsToShip);

    if (empty($items)) {
        throw new ShippingException('لا توجد عناصر للشحن');
    }

    // ═══ 3. ✅ حلّ snapshot العنوان مع الإحداثيات (4 مستويات fallback) ═══
    $snapshot = $this->resolveShippingSnapshot($subOrder, $branch);

    if (empty($snapshot['latitude']) || empty($snapshot['longitude'])) {
        Log::error('❌ Cannot create shipment: no valid coordinates', [
            'sub_order_id' => $subOrder->id,
            'order_id'     => $subOrder->order_id,
            'branch_id'    => $subOrder->branch_id,
        ]);

        throw new ShippingException(
            'لا يمكن إنشاء الشحنة: لا تتوفر إحداثيات تسليم صحيحة. ' .
            'يرجى تحديث عنوان العميل.'
        );
    }

    return DB::transaction(function () use (
        $subOrder,
        $carrierId,
        $shippingMethodName,
        $shippingCost,
        $items,
        $trackingNumber,
        $trackingUrl,
        $snapshot,
    ) {

        // ═══ 4. إنشاء الشحنة ═══
        $shipment = Shipment::create([
            'sub_order_id'              => $subOrder->id,
            'order_id'                  => $subOrder->order_id,
            'branch_id'                 => $subOrder->branch_id,
            'carrier_id'                => $carrierId,
            'shipment_number'           => 'SH-' . date('Y') . '-' . strtoupper(Str::random(6)),
            'tracking_number'           => $trackingNumber,
            'tracking_url'              => $trackingUrl,
            'shipping_method_name'      => $shippingMethodName,
            'shipping_cost'             => $shippingCost,

            // ✅ snapshot كامل مع lat/lng
            'shipping_address_snapshot' => $snapshot,

            'total_weight_kg'           => $this->calculateTotalWeight($items),
            'package_count'             => 1,
            'status'                    => $trackingNumber
                ? ShipmentStatus::LABEL_CREATED->value
                : ShipmentStatus::PENDING->value,
            'label_created_at'          => $trackingNumber ? now() : null,
        ]);

        Log::info('✅ Shipment created', [
            'shipment_id'  => $shipment->id,
            'shipment_num' => $shipment->shipment_number,
            'sub_order_id' => $subOrder->id,
            'order_id'     => $subOrder->order_id,
            'coordinates'  => [
                'lat'    => $snapshot['latitude'],
                'lng'    => $snapshot['longitude'],
                'source' => $snapshot['_source'] ?? 'unknown',
            ],
        ]);

        // ═══ 5. إنشاء DeliveryTask (Stage 18) ═══
        try {
            if (!$shipment->delivery_task_id) {
                $deliveryTask = app(\App\Services\Delivery\DeliveryTaskService::class)
                    ->createFromShipment($shipment);

                Log::info('✅ DeliveryTask created from shipment', [
                    'shipment_id'  => $shipment->id,
                    'task_id'      => $deliveryTask->id,
                    'task_number'  => $deliveryTask->task_number,
                    'delivery_lat' => $deliveryTask->delivery_lat,
                    'delivery_lng' => $deliveryTask->delivery_lng,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('❌ DeliveryTask creation failed', [
                'shipment_id' => $shipment->id,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);
            // لا نُرمي — الشحنة موجودة
        }

        // ═══ 6. ربط العناصر ═══
        foreach ($items as $orderItemId => $quantity) {
            ShipmentItem::create([
                'shipment_id'   => $shipment->id,
                'order_item_id' => $orderItemId,
                'quantity'      => $quantity,
            ]);
        }

        // ═══ 7. تحديث SubOrder إن وُجد tracking ═══
        if ($trackingNumber) {
            $subOrder->update([
                'status'                    => 'shipped',
                'shipped_at'                => now(),
                'shipping_tracking_number'  => $trackingNumber,
                'shipping_company'          => $shipment->carrier?->display_name ?? 'شحن يدوي',
            ]);
        }

        // ═══ 8. إشعار العميل ═══
        try {
            $customer = $shipment->order?->customer?->user;

            if ($customer && class_exists(\App\Notifications\ShipmentShippedNotification::class)) {
                $customer->notify(new \App\Notifications\ShipmentShippedNotification($shipment));
            }
        } catch (\Throwable $e) {
            Log::warning("فشل إشعار الشحن: {$e->getMessage()}");
        }

        return $shipment;
    });
}

/**
 * ✅ حلّ snapshot العنوان — 4 مستويات fallback
 *
 * الأولوية:
 *   1. Order.shipping_address_snapshot (مع lat/lng)
 *   2. Address المباشر من DB (الأحدث)
 *   3. SubOrder.order.shipping_address_snapshot
 *   4. Branch (كـ fallback أخير)
 *
 * @return array  snapshot مع lat/lng + _source للمصدر
 */
protected function resolveShippingSnapshot(SubOrder $subOrder, ?object $branch = null): array
{
    $subOrder->loadMissing('order');
    $order = $subOrder->order;

    // ═══════════════════════════════════════════════════════════
    // المستوى 1: Order.shipping_address_snapshot (الأساسي)
    // ═══════════════════════════════════════════════════════════
    $snapshot = $order->shipping_address_snapshot ?? [];

    if (is_string($snapshot)) {
        $snapshot = json_decode($snapshot, true) ?? [];
    }

    if (is_array($snapshot) && !empty($snapshot['latitude']) && !empty($snapshot['longitude'])) {
        $snapshot['_source'] = 'order_snapshot';
        return $snapshot;
    }

    Log::info('📌 Shipment snapshot: order snapshot missing coords — trying Address', [
        'sub_order_id' => $subOrder->id,
        'order_id'     => $order?->id,
    ]);

    // ═══════════════════════════════════════════════════════════
    // المستوى 2: Address من DB (الأحدث)
    // ═══════════════════════════════════════════════════════════
    if ($order?->shipping_address_id) {
        $address = \App\Models\Address::find($order->shipping_address_id);

        if ($address && $address->hasCoordinates()) {
            $resolved = $address->toSnapshot();
            $resolved['_source'] = 'address_db';

            Log::info('✅ Shipment snapshot: resolved from Address DB', [
                'sub_order_id' => $subOrder->id,
                'address_id'   => $address->id,
                'coordinates'  => [
                    'lat' => $resolved['latitude'],
                    'lng' => $resolved['longitude'],
                ],
            ]);

            // ⏭️ Self-healing: حدّث Order snapshot
            try {
                $order->update([
                    'shipping_address_snapshot' => $address->toSnapshot(),
                ]);
                Log::info('🔧 Self-healing: Order snapshot updated', ['order_id' => $order->id]);
            } catch (\Throwable $e) {
                Log::warning('Self-healing failed', ['error' => $e->getMessage()]);
            }

            return $resolved;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // المستوى 3: سنبست snapshot من SubOrder.order (مكرر — لكن احتياطي)
    // ═══════════════════════════════════════════════════════════
    if (is_array($snapshot) && !empty($snapshot)) {
        // إذا كان snapshot موجود لكن بدون إحداثيات — نحفظ الباقي
        $snapshot['_source'] = 'order_snapshot_no_coords';

        Log::warning('⚠️ Shipment snapshot: using order snapshot WITHOUT coordinates', [
            'sub_order_id' => $subOrder->id,
            'snapshot_keys' => array_keys($snapshot),
        ]);

        return $snapshot;
    }

    // ═══════════════════════════════════════════════════════════
    // المستوى 4: Branch (fallback أخير — تحذير)
    // ═══════════════════════════════════════════════════════════
    if ($branch && $branch->latitude && $branch->longitude) {
        Log::warning('⚠️ Shipment snapshot: using BRANCH coordinates (last resort)', [
            'sub_order_id' => $subOrder->id,
            'branch_id'    => $branch->id,
        ]);

        return [
            '_source'   => 'branch_fallback',
            'latitude'  => (float) $branch->latitude,
            'longitude' => (float) $branch->longitude,
            'city'      => $branch->city,
            'country'   => $branch->country,
            'country_code' => $branch->country_code ?? null,
            'full_name' => 'عنوان الفرع (احتياطي)',
            'phone'     => $branch->phone ?? null,
        ];
    }

    // ❌ لا يوجد أي مصدر
    return [];
}
    /**
     * ✅ تحصيل الدفع عند الاستلام (COD) — نسخة تشخيصية
     */
  /**
 * ✅ تحصيل COD — تفويض إلى OrderService
 */
public function handleCodCollection(Shipment $shipment): void
{
  
    $order = $shipment->order;
    if (!$order) return;

    \Illuminate\Support\Facades\Log::warning("🚀 handleCodCollection → delegate", [
        'shipment_id' => $shipment->id,
        'order_id'    => $order->id,
    ]);

    $orderService = app(\App\Services\OrderService::class);

    // ✅ عالج فقط SubOrders المُسلَّمة
    foreach ($order->subOrders()->get() as $subOrder) {
        if ($subOrder->status === 'delivered') {
            try {
                $orderService->collectCodForSubOrder($subOrder);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error(
                    "Failed for SubOrder #{$subOrder->id}: {$e->getMessage()}"
                );
            }
        }
    }

    // ✅ إعادة حساب حالة الدفع الرئيسي
    $orderService->recalculateOrderPaymentStatus($order->fresh());
}

    /**
     * ✅ تحديث حالة الشحنة — العملية المحورية
     */
 
 public function updateShipmentStatus(Shipment $shipment, string $newStatus, ?string $note = null): void
    {
        $oldStatus = $shipment->status;

        Log::warning("🚨 Shipment::updateShipmentStatus START", [
            'shipment_id'     => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'old_status'      => $oldStatus,
            'new_status'      => $newStatus,
        ]);

        // ═══ المرحلة 1: Shipment + المخزون ═══
        try {
            DB::transaction(function () use ($shipment, $newStatus, $note, $oldStatus) {

                if (
                    in_array($newStatus, [
                        ShipmentStatus::PICKED_UP->value,
                        ShipmentStatus::IN_TRANSIT->value,
                        ShipmentStatus::OUT_FOR_DELIVERY->value,
                        ShipmentStatus::DELIVERED->value,
                    ])
                    && in_array($oldStatus, [
                        ShipmentStatus::PENDING->value,
                        ShipmentStatus::LABEL_CREATED->value,
                    ])
                ) {
                    $this->finalizeShipmentItemsInventory($shipment);
                }

                if (in_array($newStatus, [
                    ShipmentStatus::RETURNED->value,
                    ShipmentStatus::CANCELLED->value,
                ])) {
                    if (in_array($oldStatus, [
                        ShipmentStatus::PENDING->value,
                        ShipmentStatus::LABEL_CREATED->value,
                    ])) {
                        $this->releaseShipmentItemsReserved($shipment);
                    } else {
                        $this->restoreShipmentItemsInventory($shipment);
                    }
                }

                $shipment->updateStatus($newStatus);

                if ($note) {
                    $shipment->trackingEvents()->create([
                        'status'          => $newStatus,
                        'description'     => $note,
                        'event_timestamp' => now(),
                        'source'          => 'manual',
                    ]);
                }
            });

            Log::info("✅ المرحلة 1 — Shipment updated");

        } catch (\Throwable $e) {
            Log::error("❌ المرحلة 1 — FAILED", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
// ═══════════════════════════════════════════════════════════════
// ✅ المرحلة 2: مزامنة SubOrder + History (بدون مخزون)
// ═══════════════════════════════════════════════════════════════
try {
    $this->syncSubOrderStatusFromShipment($shipment->fresh(), $newStatus);
    Log::info("✅ المرحلة 2 — Sync done");
} catch (\Throwable $e) {
    Log::error("❌ المرحلة 2 — FAILED", [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);
}

        // ═══ المرحلة 3: COD Collection ═══
        if ($newStatus === ShipmentStatus::DELIVERED->value) {
            try {
                $this->handleCodCollection($shipment->fresh());
                Log::info("✅ المرحلة 3 — COD done");
            } catch (\Throwable $e) {
                Log::error("❌ المرحلة 3 — FAILED", [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // ═══ المرحلة 4: الإشعارات ═══
        try {
            $customer = $shipment->order?->customer?->user;

            if ($customer) {
                if (class_exists(\App\Notifications\ShipmentStatusUpdatedNotification::class)) {
                    $customer->notify(
                        new \App\Notifications\ShipmentStatusUpdatedNotification(
                            $shipment->fresh(),
                            $newStatus
                        )
                    );
                }

                if ($newStatus === ShipmentStatus::DELIVERED->value) {
                    if (class_exists(\App\Notifications\ShipmentDeliveredNotification::class)) {
                        $customer->notify(
                            new \App\Notifications\ShipmentDeliveredNotification($shipment->fresh())
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("⚠️ المرحلة 4 — FAILED: {$e->getMessage()}");
        }

        Log::warning("✅ Shipment::updateShipmentStatus END", [
            'shipment_id'  => $shipment->id,
            'final_status' => $shipment->fresh()->status,
        ]);
    }   
 /**
 * ✅ مزامنة حالة SubOrder من حالة الشحنة
 *
 * - لا تلمس المخزون (مسؤولية updateShipmentStatus)
 * - تستدعي OrderService::updateSubOrderStatus مع $skipInventory = true
 * - تمنع التكرار في order_status_history
 */
protected function syncSubOrderStatusFromShipment(
    Shipment $shipment,
    string $newShipmentStatus
): void {
    $subOrder = $shipment->subOrder;

    if (!$subOrder) {
        Log::warning("⚠️ [Sync] لا يوجد SubOrder للشحنة", [
            'shipment_id' => $shipment->id,
        ]);
        return;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ خريطة: حالة الشحنة → حالة الطلب الفرعي
    // ═══════════════════════════════════════════════════════════
    $statusMap = [
        ShipmentStatus::PICKED_UP->value        => 'shipped',
        ShipmentStatus::IN_TRANSIT->value       => 'shipped',
        ShipmentStatus::OUT_FOR_DELIVERY->value => 'shipped',
        ShipmentStatus::DELIVERED->value        => 'delivered',
        ShipmentStatus::RETURNED->value         => 'returned',
        ShipmentStatus::CANCELLED->value        => 'cancelled',
        ShipmentStatus::PENDING->value          => null,
        ShipmentStatus::LABEL_CREATED->value    => null,
        ShipmentStatus::FAILED_DELIVERY->value  => null,
    ];

    if (!array_key_exists($newShipmentStatus, $statusMap)) {
        Log::info("ℹ️ [Sync] حالة الشحنة لا تُغيّر SubOrder", [
            'shipment_status' => $newShipmentStatus,
        ]);
        return;
    }

    $targetStatus = $statusMap[$newShipmentStatus];

    if (!$targetStatus) {
        return;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ SubOrder بالحالة المطلوبة مسبقاً → تخطي
    // ═══════════════════════════════════════════════════════════
    if ($subOrder->status === $targetStatus) {
        Log::info("⏭️ [Sync] SubOrder بالحالة المطلوبة مسبقاً", [
            'sub_order_id' => $subOrder->id,
            'status'       => $targetStatus,
        ]);
        return;
    }

    Log::warning("🔄 [Sync] مزامنة SubOrder من الشحنة", [
        'sub_order_id'    => $subOrder->id,
        'from'            => $subOrder->status,
        'to'              => $targetStatus,
        'shipment_id'     => $shipment->id,
        'shipment_status' => $newShipmentStatus,
    ]);

    try {
        $orderService = app(\App\Services\OrderService::class);

        // ─── الإلغاء → معالجة خاصة ───
        if ($targetStatus === 'cancelled') {
            $orderService->handleBranchCancellation(
                $subOrder,
                "إلغاء من الشحنة #{$shipment->shipment_number}"
            );
            return;
        }

        // ─── ✅ باقي الحالات → skipInventory = true ───
        $orderService->updateSubOrderStatus(
            $subOrder,
            $targetStatus,
            "تحديث تلقائي من الشحنة #{$shipment->shipment_number}",
            true  // ← ✅ تخطي المخزون
        );

        Log::warning("✅ [Sync] تمت المزامنة بنجاح", [
            'sub_order_id' => $subOrder->id,
            'new_status'   => $subOrder->fresh()->status,
        ]);

    } catch (\Throwable $e) {
        Log::error("❌ [Sync] فشل المزامنة — فرض التحديث", [
            'sub_order_id' => $subOrder->id,
            'error'        => $e->getMessage(),
            'trace'        => $e->getTraceAsString(),
        ]);

        // ✅ Fallback
        $this->forceSubOrderStatusFromShipment($subOrder, $targetStatus, $shipment);
    }
}
/**
 * ✅ فرض تحديث SubOrder (Fallback)
 *    لا يلمس المخزون — فقط الحالة + History
 */
protected function forceSubOrderStatusFromShipment(
    SubOrder $subOrder,
    string $targetStatus,
    Shipment $shipment
): void {
    Log::warning("⚠️ [Force] فرض تحديث SubOrder", [
        'sub_order_id' => $subOrder->id,
        'old_status'   => $subOrder->status,
        'new_status'   => $targetStatus,
    ]);

    DB::transaction(function () use ($subOrder, $targetStatus, $shipment) {

        $oldStatus = $subOrder->status;

        if ($oldStatus === $targetStatus) return;

        // 1) تحديث الحالة
        $updateData = ['status' => $targetStatus];

        match ($targetStatus) {
            'shipped'   => $updateData['shipped_at']   = now(),
            'delivered' => $updateData['delivered_at'] = now(),
            default     => null,
        };

        $subOrder->update($updateData);

        // 2) History (مع منع التكرار)
        try {
            $recentExists = \App\Models\OrderStatusHistory::where('sub_order_id', $subOrder->id)
                ->where('old_status', $oldStatus)
                ->where('new_status', $targetStatus)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->exists();

            if (!$recentExists) {
                \App\Models\OrderStatusHistory::create([
                    'sub_order_id' => $subOrder->id,
                    'old_status'   => $oldStatus,
                    'new_status'   => $targetStatus,
                    'changed_by'   => auth()->id(),
                    'changer_type' => 'system',
                    'comment'      => "فرض من الشحنة #{$shipment->shipment_number} (fallback)",
                    'ip_address'   => request()?->ip(),
                ]);

                Log::warning("✅ [Force] تم تسجيل History");
            }
        } catch (\Throwable $e) {
            Log::error("History failed: {$e->getMessage()}");
        }

        // 3) ✅ لا نلمس المخزون — مسؤولية updateShipmentStatus

        // 4) إعادة حساب الطلب الرئيسي
        try {
            app(\App\Services\OrderService::class)
                ->forceRecalculateOrderStatus($subOrder->order->fresh());
        } catch (\Throwable $e) {
            Log::warning("Recalc failed: {$e->getMessage()}");
        }
    });
}
    public function syncTrackingFromCarrier(Shipment $shipment): void
    {
        if (!$shipment->carrier || !$shipment->tracking_number) return;

        try {
            Log::info('Tracking sync skipped for shipment ' . $shipment->id);
        } catch (\Exception $e) {
            Log::error('Tracking sync failed', ['shipment_id' => $shipment->id, 'error' => $e->getMessage()]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // Private Methods
    // ═══════════════════════════════════════════════════════════════

    private function resolveItems(SubOrder $subOrder, array $itemsToShip): array
    {
        if (empty($itemsToShip)) {
            return $subOrder->items()
                ->whereNotIn('id', ShipmentItem::whereHas('shipment', fn($q) => $q->where('sub_order_id', $subOrder->id))->pluck('order_item_id'))
                ->pluck('quantity', 'id')
                ->toArray();
        }

        $resolved = [];
        foreach ($itemsToShip as $orderItemId => $quantity) {
            $resolved[$orderItemId] = $quantity;
        }
        return $resolved;
    }

    private function finalizeShipmentItemsInventory(Shipment $shipment): void
    {
        foreach ($shipment->items as $shipmentItem) {
            $orderItem = $shipmentItem->orderItem;
            if (!$orderItem || !$orderItem->variant) continue;

            $variant = $orderItem->variant;
            $quantity = $shipmentItem->quantity;

            $totalBefore = $variant->quantity + $variant->reserved_quantity;
            $variant->decrement('reserved_quantity', $quantity);
            $totalAfter = $variant->quantity + $variant->reserved_quantity;

            InventoryTransaction::create([
                'inventory_id'    => $variant->inventory->first()?->id,
                'type'            => 'stock_out',
                'quantity'        => $quantity,
                'quantity_before' => $totalBefore,
                'quantity_after'  => $totalAfter,
                'reference_type'  => 'shipment',
                'reference_id'    => $shipment->id,
                'notes'           => "شحن الشحنة {$shipment->shipment_number}",
            ]);
        }
    }

    private function releaseShipmentItemsReserved(Shipment $shipment): void
    {
        foreach ($shipment->items as $shipmentItem) {
            $orderItem = $shipmentItem->orderItem;
            if (!$orderItem || !$orderItem->variant) continue;

            $variant = $orderItem->variant;
            $quantity = $shipmentItem->quantity;

            $balanceBefore = $variant->quantity;
            $variant->increment('quantity', $quantity);
            $variant->decrement('reserved_quantity', $quantity);
            $balanceAfter = $variant->quantity;

            InventoryTransaction::create([
                'inventory_id'    => $variant->inventory->first()?->id,
                'type'            => 'release',
                'quantity'        => $quantity,
                'quantity_before' => $balanceBefore,
                'quantity_after'  => $balanceAfter,
                'reference_type'  => 'shipment',
                'reference_id'    => $shipment->id,
                'notes'           => "تحرير حجز شحنة {$shipment->shipment_number}",
            ]);
        }
    }

    private function restoreShipmentItemsInventory(Shipment $shipment): void
    {
        foreach ($shipment->items as $shipmentItem) {
            $orderItem = $shipmentItem->orderItem;
            if (!$orderItem || !$orderItem->variant) continue;

            $variant = $orderItem->variant;
            $quantity = $shipmentItem->quantity;

            $balanceBefore = $variant->quantity;
            $variant->increment('quantity', $quantity);
            $balanceAfter = $variant->quantity;

            InventoryTransaction::create([
                'inventory_id'    => $variant->inventory->first()?->id,
                'type'            => 'return',
                'quantity'        => $quantity,
                'quantity_before' => $balanceBefore,
                'quantity_after'  => $balanceAfter,
                'reference_type'  => 'shipment',
                'reference_id'    => $shipment->id,
                'notes'           => "إرجاع شحنة {$shipment->shipment_number}",
            ]);
        }
    }
/**
 * ✅ تحصيل COD للطلب مباشرة (بدون شحنة)
 *
 * يُستخدم عندما يُحدّث الفرع حالة الطلب الفرعي مباشرة
 * بدون المرور بنظام shipments
 *
 * @param Order $order
 * @param string|null $reference مرجع للتوثيق
 */
public function collectCodForOrder(\App\Models\Order $order, ?string $reference = null): void
{
    \Illuminate\Support\Facades\Log::warning("🎬 [COD-DIRECT] collectCodForOrder ENTERED", [
        'order_id'     => $order->id,
        'order_number' => $order->order_number,
        'reference'    => $reference,
    ]);

    try {
        // ═══════════════════════════════════════════════════════
        // 1) فحصات أساسية
        // ═══════════════════════════════════════════════════════
        if ($order->payment_method !== 'cash_on_delivery') {
            \Illuminate\Support\Facades\Log::warning("❌ [COD-DIRECT] ليس COD");
            return;
        }

        if ($order->payment_status === 'paid') {
            \Illuminate\Support\Facades\Log::warning("⏭️ [COD-DIRECT] محصّل مسبقاً");
            return;
        }

        // ═══════════════════════════════════════════════════════
        // 2) DB Transaction
        // ═══════════════════════════════════════════════════════
        \Illuminate\Support\Facades\Log::warning("💵 [COD-DIRECT] BEGIN Transaction");

        $codTransaction = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $reference) {

            // 2.1) جلب/إنشاء COD Transaction
            $codTransaction = \App\Models\Transaction::where('order_id', $order->id)
                ->where('payment_method', 'cash_on_delivery')
                ->where('type', 'payment')
                ->where('status', 'pending')
                ->latest()
                ->first();

            if (!$codTransaction) {
                \Illuminate\Support\Facades\Log::warning("ℹ️ [COD-DIRECT] CREATE new Transaction");

                $gateway = \App\Models\PaymentGateway::where('code', 'cod')->first();

                $codTransaction = \App\Models\Transaction::create([
                    'transaction_id' => 'COD-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
                    'order_id'       => $order->id,
                    'customer_id'    => $order->customer_id,
                    'gateway_id'     => $gateway?->id,
                    'type'           => 'payment',
                    'amount'         => $order->grand_total,
                    'currency'       => $order->currency,
                    'fee_amount'     => 0,
                    'net_amount'     => $order->grand_total,
                    'status'         => 'pending',
                    'payment_method' => 'cash_on_delivery',
                    'ip_address'     => request()?->ip(),
                ]);
            }

            \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] TX #{$codTransaction->id}");

            // 2.2) تحديث Transaction
            $codTransaction->update([
                'status'          => 'completed',
                'completed_at'    => now(),'gateway_message' => "تحصيل COD - {$sub_order->sub_order_number}",
            ]);

            \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] TX → completed");

            // 2.3) تحديث Order
            $order->update(['payment_status' => 'paid']);
            $order->refresh();

            \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] Order → paid");

            // 2.4) معالجة العمولات
            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DIRECT] Process Commissions");

            $holdingDays = (int) app(\App\Services\SettingsService::class)
                ->get('branch', 'earning_holding_days', 0);

            $subOrders = $order->subOrders()->get();

            \Illuminate\Support\Facades\Log::warning("🔍 [COD-DIRECT] SubOrders count = {$subOrders->count()}");

            foreach ($subOrders as $subOrder) {

                \Illuminate\Support\Facades\Log::warning("🔍 [COD-DIRECT] SubOrder #{$subOrder->id}");

                try {
                    $existing = \App\Models\CommissionTransaction::where('sub_order_id', $subOrder->id)->exists();

                    if ($existing) {
                        \Illuminate\Support\Facades\Log::warning("⏭️ [COD-DIRECT] SubOrder #{$subOrder->id} — موجودة");
                        continue;
                    }

                    // ✅ CommissionEngine
                    \Illuminate\Support\Facades\Log::warning("🚀 [COD-DIRECT] Calling CommissionEngine");

                    try {
                        app(\App\Services\CommissionEngine::class)->process($subOrder);
                        \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] process SUCCESS");
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("❌ [COD-DIRECT] process FAILED", [
                            'error' => $e->getMessage(),
                            'file'  => $e->getFile(),
                            'line'  => $e->getLine(),
                        ]);
                        continue;
                    }

                    // ✅ Earning
                    $earning = \App\Models\BranchEarning::where('sub_order_id', $subOrder->id)
                        ->where('status', 'pending')
                        ->first();

                    \Illuminate\Support\Facades\Log::warning("🔍 [COD-DIRECT] Earning check", [
                        'exists' => $earning !== null,
                        'amount' => $earning?->earning_amount,
                    ]);

                    if (!$earning) {
                        \Illuminate\Support\Facades\Log::warning("⚠️ [COD-DIRECT] لا يوجد Earning");
                        continue;
                    }

                    // ✅ Release or Hold
                    if ($holdingDays > 0) {
                        $earning->update([
                            'holding_period_ends_at' => now()->addDays($holdingDays),
                        ]);
                        \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] Holding period set");
                    } else {
                        \Illuminate\Support\Facades\Log::warning("🚀 [COD-DIRECT] releaseEarnings");

                        try {
                            app(\App\Services\WalletService::class)->releaseEarnings($earning);
                            \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] releaseEarnings SUCCESS");
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning("❌ [COD-DIRECT] releaseEarnings FAILED", [
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }

                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("❌ [COD-DIRECT] SubOrder #{$subOrder->id} EXCEPTION", [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] Transaction RETURN");

            return $codTransaction;
        });

        // ═══════════════════════════════════════════════════════
        // 3) الإشعارات
        // ═══════════════════════════════════════════════════════
        try {
            $customerUser = $order->customer?->user;

            if ($customerUser && class_exists(\App\Notifications\PaymentSuccessNotification::class)) {
                $customerUser->notify(new \App\Notifications\PaymentSuccessNotification($codTransaction->fresh()));
                \Illuminate\Support\Facades\Log::warning("✅ [COD-DIRECT] Notification sent");
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("⚠️ [COD-DIRECT] Notification FAILED: {$e->getMessage()}");
        }

        \Illuminate\Support\Facades\Log::warning("🎉 [COD-DIRECT] COMPLETE", [
            'order_id' => $order->id,
        ]);

    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning("💥 [COD-DIRECT] FATAL", [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    }
}
    private function calculateTotalWeight(array $items): float
    {
        $total = 0;
        foreach ($items as $orderItemId => $quantity) {
            $orderItem = OrderItem::find($orderItemId);
            if ($orderItem && $orderItem->product) {
                $total += ($orderItem->product->weight ?? 0.5) * $quantity;
            }
        }
        return round($total, 2);
    }
}