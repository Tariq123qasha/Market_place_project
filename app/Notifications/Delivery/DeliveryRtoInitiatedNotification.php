<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryRtoInitiatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public DeliveryTask $task,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'delivery_rto_initiated',
            'title'      => 'إرجاع للمستودع ⚠️',
            'body'       => "مهمة #{$this->task->task_number} — السبب: {$this->reason}",
            'action_url' => route('agent.tasks.show', $this->task->id),
            'task_id'    => $this->task->id,
            'reason'     => $this->reason,
        ];
    }
}