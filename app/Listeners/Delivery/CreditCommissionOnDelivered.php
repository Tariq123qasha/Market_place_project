<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskDelivered;
use App\Services\Delivery\DeliveryCommissionService;
use Illuminate\Support\Facades\Log;

class CreditCommissionOnDelivered
{
    public function __construct(protected DeliveryCommissionService $commissionService) {}

    public function handle(DeliveryTaskDelivered $event): void
    {
        try {
            $this->commissionService->creditForTask($event->task);
        } catch (\Throwable $e) {
            Log::error('Credit commission on delivered failed', [
                'task_id' => $event->task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}