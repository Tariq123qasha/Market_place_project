<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryTaskOfferedNotification extends Notification implements ShouldQueue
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
            'type'        => 'delivery_task_offered',
            'title'       => 'مهمة جديدة 🚚',
            'body'        => "عرض لمهمة #{$this->task->task_number} — تنتهي خلال 5 دقائق",
            'action_url'  => route('agent.tasks.show', $this->task->id),
            'task_id'     => $this->task->id,
            'expires_at'  => $this->task->current_offer_expires_at?->toIso8601String(),
            'priority'    => $this->task->priority->value,
        ];
    }
}