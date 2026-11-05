<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryTaskCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public DeliveryTask $task,
        public string $reason,
        public string $cancelledBy = 'system',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $by = match($this->cancelledBy) {
            'customer' => 'العميل',
            'admin'    => 'الإدارة',
            'branch'   => 'الفرع',
            default    => 'النظام',
        };

        return [
            'type'        => 'delivery_task_cancelled',
            'title'       => 'إلغاء مهمة ❌',
            'body'        => "ألغى {$by} المهمة #{$this->task->task_number} — السبب: {$this->reason}",
            'action_url'  => route('agent.tasks.show', $this->task->id),
            'task_id'     => $this->task->id,
            'reason'      => $this->reason,
            'cancelled_by' => $this->cancelledBy,
        ];
    }
}