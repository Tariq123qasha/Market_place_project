<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskCreated;
use App\Events\Delivery\DeliveryTaskAssigned;
use App\Events\Delivery\DeliveryTaskAccepted;
use App\Events\Delivery\DeliveryTaskDelivered;
use App\Events\Delivery\DeliveryTaskFailed;
use App\Events\Delivery\DeliveryTaskRtoInitiated;
use Illuminate\Support\Facades\Log;

/**
 * LogDeliveryTaskEvents — تسجيل موحّد لكل الأحداث في log file.
 *
 * للمراقبة، التدقيق، والتحليل لاحقاً.
 */
class LogDeliveryTaskEvents
{
    public function handle(object $event): void
    {
        $eventName = class_basename($event);
        $task = $event->task ?? null;

        Log::channel('daily')->info("Delivery: {$eventName}", [
            'task_id'       => $task?->id,
            'task_number'   => $task?->task_number,
            'agent_id'      => $task?->agent_id ?? ($event->agentId ?? null),
            'status'        => $task?->status?->value,
            'event_data'    => $this->extractData($event),
            'timestamp'     => now()->toIso8601String(),
        ]);
    }

    private function extractData(object $event): array
    {
        $data = [];
        foreach (get_object_vars($event) as $key => $value) {
            if ($key === 'task') continue;
            if (is_scalar($value) || is_array($value)) {
                $data[$key] = $value;
            }
        }
        return $data;
    }
}