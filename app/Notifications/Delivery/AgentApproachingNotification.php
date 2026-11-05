<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AgentApproachingNotification extends Notification implements ShouldQueue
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
        $distanceText = $this->distanceKm < 1
            ? round($this->distanceKm * 1000) . ' متر'
            : round($this->distanceKm, 1) . ' كم';

        return [
            'type'          => 'delivery_agent_approaching',
            'title'         => '🛵 المندوب على وشك الوصول',
            'body'          => "المندوب على بعد {$distanceText} من موقعك.",
            'task_id'       => $this->task->id,
            'task_number'   => $this->task->task_number,
            'distance_km'   => $this->distanceKm,
            'tracking_url'  => $this->task->tracking_token
                ? route('delivery.track.public', ['token' => $this->task->tracking_token])
                : null,
            'agent_name'    => $this->task->agent?->short_name ?? $this->task->agent?->full_name,
            'action_url'    => $this->task->tracking_token
                ? route('delivery.track.public', ['token' => $this->task->tracking_token])
                : null,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🛵 المندوب على وشك الوصول')
            ->line("المندوب على بعد " . round($this->distanceKm, 1) . " كم من موقعك.")
            ->action('تتبع مباشر', route('delivery.track.public', ['token' => $this->task->tracking_token]));
    }
}