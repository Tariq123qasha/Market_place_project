<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderDeliveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly DeliveryTask $task,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('delivery.notifications.email_enabled', true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'        => 'order_delivered',
            'title'       => '🎉 تم تسليم طلبك بنجاح',
            'body'        => sprintf(
                'طلبك %s وصل إليك. شكراً لك!',
                $this->task->task_number
            ),
            'task_id'     => $this->task->id,
            'task_number' => $this->task->task_number,
            'delivered_at' => $this->task->delivered_at?->toIso8601String(),
            'action_url'  => route('orders.show', $this->task->order_id),
            'icon'        => 'fa-check-double',
            'color'       => 'green',
            'celebratory' => true,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🎉 تم تسليم طلبك — ' . $this->task->task_number)
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم تسليم طلبك بنجاح.')
            ->line('نشكرك على ثقتك بنا.')
            ->action('قيّم تجربتك', route('orders.show', $this->task->order_id))
            ->line('نأمل أن نراك مرة أخرى!');
    }
}