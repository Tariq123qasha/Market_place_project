<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderOnTheWayNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly DeliveryTask $task,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        // ✅ إضافة البريد إذا كان مفعّلاً
        if (config('delivery.notifications.email_enabled', true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        $agent = $this->task->agent;

        return [
            'type'         => 'order_on_the_way',
            'title'        => '🛵 طلبك في الطريق',
            'body'         => sprintf(
                'المندوب %s بدأ التوصيل. تتبع طلبك مباشرة.',
                $agent?->short_name ?? $agent?->full_name ?? 'مندوب'
            ),
            'task_id'      => $this->task->id,
            'task_number'  => $this->task->task_number,
            'agent_name'   => $agent?->short_name ?? $agent?->full_name,
            'agent_phone'  => $agent?->phone,
            'action_url'   => $this->getTrackingUrl(),
            'icon'         => 'fa-motorcycle',
            'color'        => 'blue',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $agent = $this->task->agent;

        return (new MailMessage)
            ->subject('🛵 طلبك في الطريق — ' . $this->task->task_number)
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('طلبك بدأ رحلة التوصيل.')
            ->line('**المندوب:** ' . ($agent?->full_name ?? '—'))
            ->line('**الجوال:** ' . ($agent?->phone ?? '—'))
            ->line('**العمولة المتوقعة:** ' . number_format($this->task->total_commission, 2) . ' ر.س')
            ->action('تتبع الطلب مباشرة', $this->getTrackingUrl())
            ->line('شكراً لاستخدامك خدمتنا!');
    }

    protected function getTrackingUrl(): ?string
    {
        if (!$this->task->tracking_token) {
            return null;
        }

        return route('delivery.track.public', ['token' => $this->task->tracking_token]);
    }
}