<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryTaskDeliveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DeliveryTask $task) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'delivery_task_delivered',
            'title'      => 'تم التوصيل بنجاح 🎉',
            'body'       => "مهمة #{$this->task->task_number} — " .
                            ($this->task->agent?->short_name ?: 'المندوب') . ' أكمل التوصيل',
            'action_url' => route('agent.tasks.show', $this->task->id),
            'task_id'    => $this->task->id,
            'agent_id'   => $this->task->agent_id,
            'delivered_at' => $this->task->delivered_at?->toIso8601String(),
        ];
    }
}