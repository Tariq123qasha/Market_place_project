<?php
// app/Notifications/ShipmentShippedNotification.php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShipmentShippedNotification extends Notification implements ShouldQueue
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
            ->subject('تم شحن طلبك 📦')
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('تم شحن طلبك.')
            ->line('رقم التتبع: ' . $this->shipment->tracking_number)
            ->line('شركة الشحن: ' . ($this->shipment->carrier?->display_name ?? 'غير محدد'))
            ->action('تتبع الشحنة', url('/shipment/track/' . $this->shipment->id))
            ->salutation('مع تحيات فريق ' . config('app.name'));
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'shipment_shipped',
            'title' => 'تم شحن طلبك 📦',
            'body' => 'رقم التتبع: ' . $this->shipment->tracking_number,
            'shipment_id' => $this->shipment->id,
            'order_id' => $this->shipment->order_id,
        ];
    }
}