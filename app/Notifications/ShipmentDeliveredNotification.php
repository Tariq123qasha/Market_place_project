<?php
// app/Notifications/ShipmentDeliveredNotification.php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShipmentDeliveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Shipment $shipment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم تسليم طلبك ✨')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم تسليم طلبك بنجاح.')
            ->line('نتمنى أن يعجبك المنتج!')
            ->action('تقييم المنتج', url('/orders/' . $this->shipment->order_id))
            ->salutation('مع تحيات فريق ' . config('app.name'));
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'shipment_delivered',
            'title' => 'تم تسليم طلبك ✨',
            'body' => 'تم تسليم طلبك بنجاح',
            'shipment_id' => $this->shipment->id,
            'order_id' => $this->shipment->order_id,
        ];
    }
}