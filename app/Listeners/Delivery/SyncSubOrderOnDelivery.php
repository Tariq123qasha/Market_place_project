<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskDelivered;
use App\Services\OrderService;
use Illuminate\Support\Facades\Log;

class SyncSubOrderOnDelivery
{
    public function __construct(protected OrderService $orderService) {}

    public function handle(DeliveryTaskDelivered $event): void
    {
        try {
            $task = $event->task;

            if ($task->subOrder) {
                // المخزون تم في DeliveryTaskService
                $this->orderService->updateSubOrderStatus(
                    $task->subOrder,
                    'delivered',
                    "تم التسليم عبر مندوب #{$task->agent_id}",
                    skipInventory: true,
                );
            }
        } catch (\Throwable $e) {
            Log::error('Sync sub-order on delivery failed', [
                'task_id' => $event->task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}