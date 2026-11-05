<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryTaskAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public DeliveryTask $task,
        public string $method = 'auto',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $label = match($this->method) {
            'manual' => 'أسندها لك المشرف',
            'auto'   => 'تم إسنادها تلقائياً',
            'self'   => 'أسندتها لنفسك',
            default  => 'تم الإسناد',
        };

        return [
            'type'        => 'delivery_task_assigned',
            'title'       => 'تم إسناد مهمة ✅',
            'body'        => "مهمة #{$this->task->task_number} — {$label}",
            'action_url'  => route('agent.tasks.show', $this->task->id),
            'task_id'     => $this->task->id,
            'method'      => $this->method,
        ];
    }
}