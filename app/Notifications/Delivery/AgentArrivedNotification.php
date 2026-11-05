<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AgentArrivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly float $distanceKm,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $agent = $this->task->agent;

        return [
            'type'        => 'agent_arrived',
            'title'       => '✅ المندوب وصل!',
            'body'        => sprintf(
                '%s وصل إلى موقعك. جاهز لاستلام طلبك.',
                $agent?->short_name ?? $agent?->full_name ?? 'المندوب'
            ),
            'task_id'     => $this->task->id,
            'task_number' => $this->task->task_number,
            'agent_name'  => $agent?->short_name ?? $agent?->full_name,
            'agent_phone' => $agent?->phone,
            'distance_km' => $this->distanceKm,
            'action_url'  => $this->task->tracking_token
                ? route('delivery.track.public', ['token' => $this->task->tracking_token])
                : null,
            'icon'        => 'fa-map-marker-alt',
            'color'       => 'green',
            'urgent'      => true,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('✅ المندوب وصل — ' . $this->task->task_number)
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('المندوب وصل إلى موقعك.')
            ->line('يرجى التوجه لاستلام طلبك.');
    }
}