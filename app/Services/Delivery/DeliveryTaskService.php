<?php

namespace App\Services\Delivery;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Enums\Delivery\TaskStatus;
use App\Events\Delivery\DeliveryTaskCancelled;
use App\Events\Delivery\DeliveryTaskCreated;
use App\Events\Delivery\DeliveryTaskDelivered;
use App\Events\Delivery\DeliveryTaskFailed;
use App\Exceptions\Delivery\TaskException;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskLog;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DeliveryTaskService — إدارة كامل دورة حياة المهمة.
 *
 * المسؤوليات:
 *  - إنشاء المهمة (من شحنة أو طلب)
 *  - State machine للحالات (17 حالة)
 *  - تحديث SubOrder المقابل
 *  - تسجيل كل تغيير في DeliveryTaskLog
 *  - إطلاق الأحداث
 */
class DeliveryTaskService
{
    /**
     * خريطة الانتقالات المسموحة (State Machine).
     */
    protected array $transitions = [
        'pending_assignment'   => ['offered_to_agent', 'assigned', 'cancelled'],
        'offered_to_agent'     => ['accepted', 'rejected', 'expired_offer', 'cancelled'],
        'assigned'             => ['accepted', 'rejected', 'cancelled'],
        'accepted'             => ['heading_to_warehouse', 'cancelled'],
        'rejected'             => ['pending_assignment', 'cancelled'],
        'expired_offer'        => ['pending_assignment', 'cancelled'],
        'heading_to_warehouse' => ['at_warehouse', 'cancelled'],
        'at_warehouse'         => ['picked_up', 'cancelled'],
        'picked_up'            => ['heading_to_customer'],
        'heading_to_customer'  => ['arrived_at_customer'],
        'arrived_at_customer'  => ['delivery_attempted', 'delivered', 'failed', 'postponed'],
        'delivery_attempted'   => ['delivered', 'failed', 'postponed'],
        'delivered'            => [],
        'failed'               => ['pending_assignment', 'returned_to_origin'],
        'postponed'            => ['pending_assignment'],
        'returned_to_origin'   => [],
        'cancelled'            => [],
    ];

    public function __construct(
        protected AssignmentEngine $assignmentEngine,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 1) إنشاء المهام
    // ═══════════════════════════════════════════════════════════════

    /**
     * إنشاء مهمة من شحنة (الاستخدام الأساسي).
     */
public function createFromShipment(Shipment $shipment): DeliveryTask
{
    if ($shipment->delivery_task_id) {
        return DeliveryTask::findOrFail($shipment->delivery_task_id);
    }

    return DB::transaction(function () use ($shipment) {
        $shipment->loadMissing(['order', 'subOrder', 'branch']);

        $snapshot = $shipment->shipping_address_snapshot ?? [];

        // ═══════════════════════════════════════════════════════════
        // ✅ حساب إحداثيات التسليم — 4 مستويات مع رفض الفشل
        // ═══════════════════════════════════════════════════════════
        $deliveryLat = null;
        $deliveryLng = null;
        $coordinateSource = null;

        // 🔹 المستوى 1: من snapshot الطلب
        if (!$deliveryLat || !$deliveryLng) {
            $latFromSnapshot = data_get($snapshot, 'latitude');
            $lngFromSnapshot = data_get($snapshot, 'longitude');

            if ($latFromSnapshot && $lngFromSnapshot) {
                $deliveryLat = (float) $latFromSnapshot;
                $deliveryLng = (float) $lngFromSnapshot;
                $coordinateSource = 'snapshot';
            }
        }

        // 🔹 المستوى 2: من Address الأصلي في DB (الأدق حالياً)
        if ((!$deliveryLat || !$deliveryLng) && $shipment->order?->shipping_address_id) {
            $address = \App\Models\Address::find($shipment->order->shipping_address_id);

            if ($address && $address->latitude && $address->longitude) {
                $deliveryLat = (float) $address->latitude;
                $deliveryLng = (float) $address->longitude;
                $coordinateSource = 'address';

                \Log::info('📍 Using coordinates from Address record', [
                    'shipment_id' => $shipment->id,
                    'address_id'  => $address->id,
                    'lat'         => $deliveryLat,
                    'lng'         => $deliveryLng,
                ]);
            }
        }

        // 🔹 المستوى 3: من snapshot الطلب الأصلي (order.shipping_address_snapshot)
        if ((!$deliveryLat || !$deliveryLng) && $shipment->order?->shipping_address_snapshot) {
            $orderSnapshot = $shipment->order->shipping_address_snapshot;

            if (is_string($orderSnapshot)) {
                $orderSnapshot = json_decode($orderSnapshot, true);
            }

            $lat = data_get($orderSnapshot, 'latitude');
            $lng = data_get($orderSnapshot, 'longitude');

            if ($lat && $lng) {
                $deliveryLat = (float) $lat;
                $deliveryLng = (float) $lng;
                $coordinateSource = 'order_snapshot';
            }
        }

        // 🔴 المستوى 4: الرفض — لا إحداثيات = لا مهمة
        if (!$deliveryLat || !$deliveryLng) {
            \Log::error('❌ لا يمكن إنشاء مهمة توصيل بدون إحداثيات', [
                'shipment_id'       => $shipment->id,
                'shipment_number'   => $shipment->shipment_number ?? null,
                'order_id'          => $shipment->order_id,
                'shipping_address_id' => $shipment->order?->shipping_address_id,
                'has_snapshot'      => !empty($snapshot),
                'has_address'       => $shipment->order?->shipping_address_id !== null,
            ]);

            throw new \DomainException(
                'لا يمكن إنشاء مهمة التوصيل: عنوان العميل لا يحتوي على إحداثيات صحيحة. ' .
                'يرجى تحديث العنوان أو التواصل مع العميل لتصحيح الموقع.'
            );
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ تسجيل مصدر الإحداثيات للمراجعة
        // ═══════════════════════════════════════════════════════════
        \Log::info('✅ إحداثيات التسليم محددة', [
            'shipment_id' => $shipment->id,
            'source'      => $coordinateSource,
            'lat'         => $deliveryLat,
            'lng'         => $deliveryLng,
        ]);

        // ═══════════════════════════════════════════════════════════
        // ✅ إنشاء المهمة
        // ═══════════════════════════════════════════════════════════
        $task = DeliveryTask::create([
            'order_id'                  => $shipment->order_id,
            'sub_order_id'              => $shipment->sub_order_id,
            'shipment_id'               => $shipment->id,
            'customer_id'               => $shipment->order?->customer_id,
            'branch_id'                 => $shipment->branch_id,
            'pickup_warehouse_id'       => $this->resolvePickupWarehouse($shipment),
            'delivery_address_id'       => $shipment->order?->shipping_address_id,
            'delivery_address_snapshot' => $snapshot,

            // ✅ الإحداثيات الحقيقية
            'delivery_lat'              => $deliveryLat,
            'delivery_lng'              => $deliveryLng,

            'pieces_count'              => $this->resolvePiecesCount($shipment),
            'total_weight_kg'           => $shipment->total_weight_kg,
            'task_value'                => $shipment->subOrder?->grand_total ?? 0,
            'status'                    => 'pending_assignment',
            'priority'                  => 'normal',
            'task_type'                 => 'delivery',
            'due_at'                    => now()->addHours(24),
        ]);

        // ربط الشحنة بالمهمة
        $shipment->update(['delivery_task_id' => $task->id]);

        if ($shipment->sub_order_id) {
            $shipment->subOrder?->update(['delivery_task_id' => $task->id]);
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ الإسناد التلقائي (بدون Cache)
        // ═══════════════════════════════════════════════════════════
        $autoAssignEnabled = (bool) app(\App\Settings\DeliverySettings::class)
            ->auto_assign_enabled;

        if ($autoAssignEnabled) {
            try {
                $this->assignmentEngine->autoAssign($task);

                \Log::info('✅ Auto-assign executed', [
                    'task_id'     => $task->id,
                    'task_number' => $task->task_number,
                ]);
            } catch (\Throwable $e) {
                // ❌ لا نُفشل المهمة إذا فشل الإسناد — سيبقى pending
                \Log::error('❌ Auto-assign FAILED (task remains pending)', [
                    'task_id' => $task->id,
                    'error'   => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                ]);
            }
        } else {
            \Log::info('Auto-assign disabled — task created without assignment', [
                'task_id'     => $task->id,
                'task_number' => $task->task_number,
            ]);
        }

        return $task;
    });
}
/**
 * ✅ حساب عدد القطع — مع 3 fallbacks.
 *
 * الأولوية:
 *   1. shipment_items (الأكثر دقة بعد الشحن)
 *   2. sub_order items (قبل إنشاء ShipmentItem)
 *   3. package_count
 *   4. القيمة الافتراضية 1
 */
protected function resolvePiecesCount(Shipment $shipment): int
{
    // ═══════════════════════════════════════════════════════════════
    // 1. من ShipmentItem (الأكثر دقة)
    // ═══════════════════════════════════════════════════════════════
    try {
        $fromItems = $shipment->items()->sum('quantity');

        if ($fromItems > 0) {
            return (int) $fromItems;
        }
    } catch (\Throwable $e) {
        \Log::warning('Failed to sum shipment items', [
            'shipment_id' => $shipment->id,
            'error'       => $e->getMessage(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 2. من SubOrder->items (قبل وجود ShipmentItem)
    // ═══════════════════════════════════════════════════════════════
    try {
        if ($shipment->subOrder) {
            $fromSubOrder = $shipment->subOrder->items()->sum('quantity');

            if ($fromSubOrder > 0) {
                return (int) $fromSubOrder;
            }
        }
    } catch (\Throwable $e) {
        \Log::warning('Failed to sum subOrder items', [
            'shipment_id' => $shipment->id,
            'error'       => $e->getMessage(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 3. من package_count
    // ═══════════════════════════════════════════════════════════════
    if ($shipment->package_count && $shipment->package_count > 0) {
        return (int) $shipment->package_count;
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. Fallback
    // ═══════════════════════════════════════════════════════════════
    \Log::warning('Using fallback pieces_count = 1', [
        'shipment_id' => $shipment->id,
    ]);

    return 1;
}

    /**
     * إنشاء مهمة من طلب مباشرة (بدون شحنة).
     */
    public function createFromOrder(Order $order, int $branchId): DeliveryTask
    {
        return DB::transaction(function () use ($order, $branchId) {
            $task = DeliveryTask::create([
                'order_id'                  => $order->id,
                'customer_id'               => $order->customer_id,
                'branch_id'                 => $branchId,
                'delivery_address_id'       => $order->shipping_address_id,
                'delivery_address_snapshot' => $order->shipping_address_snapshot ?? [],
                'delivery_lat'              => data_get($order->shipping_address_snapshot, 'latitude', 0),
                'delivery_lng'              => data_get($order->shipping_address_snapshot, 'longitude', 0),
                'status'                    => TaskStatus::PENDING_ASSIGNMENT->value,
                'priority'                  => 'normal',
                'task_type'                 => 'delivery',
                'due_at'                    => now()->addHours(24),
            ]);

            $this->log($task, null, TaskStatus::PENDING_ASSIGNMENT->value, 'system', 'تم إنشاء المهمة من الطلب');
            event(new DeliveryTaskCreated($task));

            return $task;
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // 2) تحديث الحالة (State Machine)
    // ═══════════════════════════════════════════════════════════════

   public function updateStatus(
    DeliveryTask $task,
    TaskStatus $newStatus,
    ?User $actor = null,
    ?string $comment = null,
    array $metadata = [],
): DeliveryTask {
    return DB::transaction(function () use ($task, $newStatus, $actor, $comment, $metadata) {
        $task = DeliveryTask::lockForUpdate()->findOrFail($task->id);
        $oldStatus = $task->status;

        if ($oldStatus === $newStatus) return $task;

        $this->assertTransition($oldStatus, $newStatus);

        $updates = ['status' => $newStatus->value];
        $this->applyTimestamp($updates, $newStatus);
        $task->update($updates);

        // ═══════════════════════════════════════════════════════════════
        // 1. ✅ DeliveryTaskLog (سجل المهمة)
        // ═══════════════════════════════════════════════════════════════
        $this->log(
            $task,
            $oldStatus->value,
            $newStatus->value,
            $this->resolveChangerType($actor),
            $comment,
            $actor?->id,
            $metadata,
        );

        // ═══════════════════════════════════════════════════════════════
        // 2. ✅ مزامنة المخزون
        // ═══════════════════════════════════════════════════════════════
        $this->syncInventoryOnStatusChange($task, $newStatus);

        // ═══════════════════════════════════════════════════════════════
        // 3. ✅ SubOrder + Order History (عبر OrderService)
        // ═══════════════════════════════════════════════════════════════
        $this->syncSubOrderAndOrderStatus($task);
         $this->syncShipmentStatus($task, $newStatus);


        // ═══════════════════════════════════════════════════════════════
        // 4. ✅ إطلاق الحدث (يُشغل الإشعارات)
        // ═══════════════════════════════════════════════════════════════
        try {
            event(new \App\Events\Delivery\DeliveryTaskStatusChanged(
                $task->fresh(),
                $oldStatus->value,
                $newStatus->value,
                $comment,
            ));
        } catch (\Throwable $e) {
            \Log::warning('Status changed event failed', ['error' => $e->getMessage()]);
        }

        return $task->fresh();
    });
}

    protected function assertTransition(TaskStatus $from, TaskStatus $to): void
    {
        $allowed = $this->transitions[$from->value] ?? [];

        if (!in_array($to->value, $allowed, true)) {
            throw TaskException::invalidTransition($from->value, $to->value);
        }
    }

    protected function applyTimestamp(array &$updates, TaskStatus $status): void
{
    match ($status) {
        TaskStatus::PICKED_UP           => $updates['picked_up_at'] = now(),
        TaskStatus::ARRIVED_AT_CUSTOMER => $updates['customer_arrived_at'] = now(),
        TaskStatus::DELIVERED           => $updates['delivered_at'] = now(),
        TaskStatus::FAILED              => $updates['failed_at'] = now(),
        TaskStatus::POSTPONED           => $updates['postponed_at'] = now(),
        TaskStatus::RETURNED_TO_ORIGIN  => $updates['rto_at'] = now(),
        TaskStatus::CANCELLED           => $updates['cancelled_at'] = now(),
        default                         => null,
    };
}

/**
 * ✅ مزامنة المخزون حسب تغيير الحالة.
 *
 * المنطق:
 *  - picked_up → deductStock (نهائي)
 *  - cancelled → releaseStock (تحرير الحجز)
 *  - failed → releaseStock (تحرير — سيبدأ RTO)
 *  - returned_to_origin → restock (إرجاع)
 */
protected function syncInventoryOnStatusChange(DeliveryTask $task, TaskStatus $newStatus): void
{
    $inventoryService = app(\App\Services\InventoryService::class);

    $warehouseId = $task->pickup_warehouse_id ?? $task->branch?->primary_warehouse_id;

    if (!$warehouseId) {
        \Log::warning('No warehouse for inventory sync', [
            'task_id' => $task->id,
        ]);
        return;
    }

    $warehouse = \App\Models\Warehouse::find($warehouseId);

    if (!$warehouse) {
        \Log::warning('Warehouse not found', ['warehouse_id' => $warehouseId]);
        return;
    }

    $items = $task->subOrder?->items ?? collect();

    if ($items->isEmpty()) return;

    foreach ($items as $item) {
        $variant = $item->variant;
        if (!$variant) continue;

        try {
            match ($newStatus) {
                TaskStatus::PICKED_UP => $inventoryService->deductStock(
                    $warehouse,
                    $variant,
                    $item->quantity,
                    [
                        'reference_type' => 'delivery_task',
                        'reference_id'   => $task->id,
                        'notes'          => "خصم نهائي — {$task->task_number}",
                    ]
                ),

                TaskStatus::CANCELLED,
                TaskStatus::FAILED => $inventoryService->releaseStock(
                    $warehouse,
                    $variant,
                    $item->quantity,
                    [
                        'reference_type' => 'delivery_task',
                        'reference_id'   => $task->id,
                        'notes'          => "تحرير حجز — {$task->task_number}",
                    ]
                ),

                TaskStatus::RETURNED_TO_ORIGIN => $inventoryService->addStock(
                    $warehouse,
                    $variant,
                    $item->quantity,
                    [
                        'reference_type' => 'delivery_task',
                        'reference_id'   => $task->id,
                        'notes'          => "إرجاع مخزون — {$task->task_number}",
                    ]
                ),

                default => null,
            };
        } catch (\Throwable $e) {
            \Log::error('Inventory sync failed for item', [
                'task_id' => $task->id,
                'variant_id' => $variant->id,
                'new_status' => $newStatus->value,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

    // ═══════════════════════════════════════════════════════════════
    // 3) عمليات المندوب
    // ═══════════════════════════════════════════════════════════════

    public function accept(DeliveryTask $task, int $agentId): DeliveryTask
    {
        if ($task->agent_id !== $agentId && $task->current_offered_agent_id !== $agentId) {
            throw TaskException::notAssignedToAgent();
        }

        $task = $this->updateStatus(
            $task,
            TaskStatus::ACCEPTED,
            actor: null,
            comment: 'قبل المندوب المهمة',
            metadata: ['agent_id' => $agentId],
        );

        $task->update([
            'agent_id'    => $agentId,
            'accepted_at' => now(),
        ]);

        event(new \App\Events\Delivery\DeliveryTaskAccepted($task));

        return $task->fresh();
    }

    public function reject(DeliveryTask $task, int $agentId, string $reason): DeliveryTask
    {
        $task->update([
            'rejected_at'                => now(),
            'rejection_reason'           => $reason,
            'rejection_count'            => $task->rejection_count + 1,
            'current_offered_agent_id'   => null,
            'current_offer_expires_at'   => null,
        ]);

        $task = $this->updateStatus(
            $task,
            TaskStatus::REJECTED,
            actor: null,
            comment: "رفض المندوب: {$reason}",
            metadata: ['agent_id' => $agentId, 'reason' => $reason],
        );

        // إعادة الإسناد تلقائياً
        $this->assignmentEngine->autoAssign($task->fresh());

        return $task;
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) عمليات التسليم
    // ═══════════════════════════════════════════════════════════════

  public function markDelivered(DeliveryTask $task, ?array $proofData = null): DeliveryTask
{
    return DB::transaction(function () use ($task, $proofData) {
        $task = $this->updateStatus(
            $task,
            TaskStatus::DELIVERED,
            actor: auth()->user(),
            comment: 'تم التسليم',
            metadata: ['proof' => $proofData ? 'included' : null],
        );

        // ═══════════════════════════════════════════════════════════
        // SLA
        // ═══════════════════════════════════════════════════════════
        if ($task->due_at && $task->delivered_at) {
            $onTime = $task->delivered_at->lte($task->due_at);
            $task->update([
                'sla_breached'  => !$onTime,
                'total_minutes' => $task->picked_up_at
                    ? $task->picked_up_at->diffInMinutes($task->delivered_at)
                    : null,
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // ✅ جديد: إطلاق حدث التسليم (يُشغّل العمولة + الإحصائيات)
        // ═══════════════════════════════════════════════════════════
        try {
            event(new \App\Events\Delivery\DeliveryTaskDelivered(
                $task->fresh(),
                $proofData,
            ));

            \Log::info('✅ DeliveryTaskDelivered event fired', [
                'task_id'     => $task->id,
                'task_number' => $task->task_number,
                'agent_id'    => $task->agent_id,
            ]);
        } catch (\Throwable $e) {
            \Log::error('❌ DeliveryTaskDelivered event FAILED', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
            // لا نُرمي — التسليم نجح، الحدث فرعي
        }

        return $task->fresh();
    });
}

    public function markFailed(DeliveryTask $task, string $reason, ?string $notes = null): DeliveryTask
    {
        $task->increment('attempt_count');

        $task = $this->updateStatus(
            $task,
            TaskStatus::FAILED,
            actor: auth()->user(),
            comment: "فشل التوصيل: {$reason}",
            metadata: ['reason' => $reason, 'notes' => $notes],
        );

        event(new DeliveryTaskFailed($task, $reason));

        // التحقق من الحد الأقصى للمحاولات
        if ($task->attempt_count >= config('delivery.max_attempts', 3)) {
            app(DeliveryRtoService::class)->initiate($task, 'max_attempts');
        }

        return $task->fresh();
    }
/**
 * ✅ تحديد مستودع الاستلام — بثلاث طبقات.
 */
protected function resolvePickupWarehouse(Shipment $shipment): ?int
{
    $branch = $shipment->branch;

    if (!$branch) return null;

    // 1) العمود المُزامَن
    if ($branch->primary_warehouse_id) {
        return $branch->primary_warehouse_id;
    }

    // 2) استعلام مباشر
    $warehouse = \App\Models\Warehouse::where('branch_id', $branch->id)
        ->where('is_active', true)
        ->orderByDesc('is_default')
        ->orderBy('id')
        ->first();

    if ($warehouse) {
        // self-healing
        try {
            $branch->update(['primary_warehouse_id' => $warehouse->id]);
        } catch (\Throwable $e) {
            \Log::warning('Failed to sync primary_warehouse_id', [
                'branch_id' => $branch->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $warehouse->id;
    }

    \Log::error('No warehouse for branch', [
        'branch_id' => $branch->id,
        'shipment_id' => $shipment->id,
    ]);

    return null;
}
    public function postpone(DeliveryTask $task, string $newDate, ?string $reason = null): DeliveryTask
    {
        $task = $this->updateStatus(
            $task,
            TaskStatus::POSTPONED,
            actor: auth()->user(),
            comment: "تأجيل إلى {$newDate}",
            metadata: ['new_date' => $newDate, 'reason' => $reason],
        );

        $task->update([
            'due_at'        => $newDate,
            'agent_notes'   => $reason,
        ]);

        return $task->fresh();
    }

    public function cancel(DeliveryTask $task, string $reason, ?User $actor = null): DeliveryTask
    {
        if ($task->status === TaskStatus::DELIVERED) {
            throw TaskException::cannotCancelDelivered();
        }

        return $this->updateStatus(
            $task,
            TaskStatus::CANCELLED,
            actor: $actor ?? auth()->user(),
            comment: "إلغاء: {$reason}",
            metadata: ['reason' => $reason],
        );
    }

    // ═══════════════════════════════════════════════════════════════
    // 5) Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
 * ✅ مزامنة حالة SubOrder + Order الرئيسي عبر OrderService.
 *
 * نستخدم OrderService::updateSubOrderStatus مع skipInventory=true
 * لأن المخزون يُدار مباشرة من DeliveryTaskService.
 */
protected function syncSubOrderAndOrderStatus(DeliveryTask $task): void
{
    if (!$task->sub_order_id) return;

    $subOrder = \App\Models\SubOrder::find($task->sub_order_id);
    if (!$subOrder) return;

    $targetStatus = $task->status->subOrderStatus();
    if (!$targetStatus) return;
    if ($subOrder->status === $targetStatus) return;

    try {
        // ✅ OrderService يتولى OrderStatusHistory + Order الرئيسي
        app(\App\Services\OrderService::class)->updateSubOrderStatus(
            $subOrder,
            $targetStatus,
            "تحديث تلقائي من مهمة #{$task->task_number}",
            true,   // skipInventory — المخزون يُدار من DeliveryTaskService
        );
    } catch (\Throwable $e) {
    \Log::error('❌ SubOrder sync FAILED — CRITICAL', [
        'task_id'         => $task->id,
        'task_number'     => $task->task_number,
        'sub_order_id'    => $task->sub_order_id,
        'current_task_status' => $task->status->value,
        'target_sub_status'   => $targetStatus ?? 'unknown',
        'error'           => $e->getMessage(),
        'file'            => $e->getFile(),
        'line'            => $e->getLine(),
        'trace'           => $e->getTraceAsString(),
    ]);

    // ✅ سجّل في task log للتدخل اليدوي
    try {
        \App\Models\DeliveryTaskLog::create([
            'task_id'      => $task->id,
            'new_status'   => $task->status->value,
            'changer_type' => 'system',
            'comment'      => "⚠️ فشل مزامنة SubOrder: {$e->getMessage()}",
            'metadata'     => [
                'error' => $e->getMessage(),
                'trace' => substr($e->getTraceAsString(), 0, 2000),
            ],
        ]);
    } catch (\Throwable $logError) {
        \Log::emergency('Cannot write task log', [
            'task_id' => $task->id,
            'error'   => $logError->getMessage(),
        ]);
    }

    // ⚠️ لا نُعيد الرمي — التسليم نجح، sync شيء جانبي
}
}

    protected function log(
        DeliveryTask $task,
        ?string $oldStatus,
        string $newStatus,
        string $changerType,
        ?string $comment = null,
        ?int $changerId = null,
        array $metadata = [],
    ): void {
        DeliveryTaskLog::create([
            'task_id'      => $task->id,
            'old_status'   => $oldStatus,
            'new_status'   => $newStatus,
            'changer_type' => $changerType,
            'changer_id'   => $changerId,
            'comment'      => $comment,
            'metadata'     => !empty($metadata) ? $metadata : null,
            'ip_address'   => request()?->ip(),
        ]);
    }

    protected function resolveChangerType(?User $actor): string
    {
        if (!$actor) return 'system';
        if ($actor->isAdmin()) return 'admin';
        if ($actor->isDeliveryAgent()) return 'agent';
        return 'system';
    }

    protected function determinePriority(Shipment $shipment): string
    {
        // يمكن تحسينها لاحقاً بناءً على إعدادات
        return 'normal';
    }
    /**
 * ✅ مزامنة حالة الشحنة بناءً على حالة مهمة التوصيل.
 */
protected function syncShipmentStatus(DeliveryTask $task, TaskStatus $newStatus): void
{
    // التحقق من وجود شحنة مرتبطة بالمهمة
    if (!$task->shipment_id) {
        return;
    }

    $shipment = Shipment::find($task->shipment_id);

    if (!$shipment) {
        \Log::warning('⚠️ [Task→Shipment] لا توجد شحنة مرتبطة بالمهمة', [
            'task_id'     => $task->id,
            'shipment_id' => $task->shipment_id,
        ]);
        return;
    }

    // ═══ خريطة تحويل حالات المهمة إلى حالات الشحنة ═══
    $mappedStatus = match ($newStatus) {
        TaskStatus::PICKED_UP           => ShipmentStatus::PICKED_UP->value,
        TaskStatus::HEADING_TO_CUSTOMER => ShipmentStatus::IN_TRANSIT->value,
        TaskStatus::ARRIVED_AT_CUSTOMER => ShipmentStatus::OUT_FOR_DELIVERY->value,
        TaskStatus::DELIVERED           => ShipmentStatus::DELIVERED->value,
        TaskStatus::FAILED              => ShipmentStatus::FAILED_DELIVERY->value ?? null,
        TaskStatus::RETURNED_TO_ORIGIN  => ShipmentStatus::RETURNED->value,
        TaskStatus::CANCELLED           => ShipmentStatus::CANCELLED->value,
        default                         => null,
    };

    // إذا كانت الحالة لا تتطلب تحديث الشحنة (مثل accepted أو at_warehouse) نخرج
    if (!$mappedStatus) {
        return;
    }

    // تحديث الشحنة إذا كانت حالتها مختلفة
    if ($shipment->status !== $mappedStatus) {
        $oldShipmentStatus = $shipment->status;
        
        // ✅ نستخدم الموديل مباشرة لتجنب خصم المخزون مرة أخرى
        $shipment->updateStatus($mappedStatus);

        \Log::info('🚚 [Task→Shipment] تم مزامنة حالة الشحنة مع المهمة', [
            'task_id'            => $task->id,
            'task_number'        => $task->task_number,
            'shipment_id'        => $shipment->id,
            'old_shipment_status'=> $oldShipmentStatus,
            'new_shipment_status'=> $mappedStatus,
        ]);
    }
}

}