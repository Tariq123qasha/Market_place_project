<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryPODRequiredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DeliveryTask $task) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $requirements = [];
        if ($this->task->task_value >= config('delivery.pod_id_verify_threshold', 5000)) {
            $requirements[] = 'تحقق هوية';
        } elseif ($this->task->task_value >= config('delivery.pod_otp_threshold', 1000)) {
            $requirements[] = 'OTP';
        }
        $requirements[] = 'توقيع وصورة';

        return [
            'type'         => 'delivery_pod_required',
            'title'        => 'إثبات التسليم مطلوب 📝',
            'body'         => "مهمة #{$this->task->task_number} — المطلوب: " . implode(', ', $requirements),
            'action_url'   => route('agent.pod.show', $this->task->id),
            'task_id'      => $this->task->id,
            'requirements' => $requirements,
        ];
    }
}