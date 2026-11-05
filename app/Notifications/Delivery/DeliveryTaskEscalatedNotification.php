<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DeliveryTaskEscalatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DeliveryTask $task) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $reason = match (true) {
            $this->task->rejection_count >= 5
                => "تم رفضها {$this->task->rejection_count} مرات",
            $this->task->created_at->diffInMinutes(now()) >= 30
                => 'عالقة لأكثر من 30 دقيقة',
            default => 'تحتاج إسناد يدوي',
        };

        return [
            'type'       => 'delivery_task_escalated',
            'title'      => '⚠️ مهمة توصيل عالقة',
            'body'       => "المهمة #{$this->task->task_number} — {$reason}",
            'action_url' => route('admin.delivery.assignments.index'),
            'task_id'    => $this->task->id,
            'reason'     => $reason,
            'priority'   => 'urgent',
        ];
    }
}