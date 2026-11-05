<?php
// app/Notifications/ShipmentStatusUpdatedNotification.php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShipmentStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Shipment $shipment,
        protected string $status
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $titles = [
            'picked_up' => 'تم استلام شحنتك 📦',
            'in_transit' => 'شحنتك في الطريق 🚚',
            'out_for_delivery' => 'شحنتك خرجت للتوصيل 🚀',
            'failed_delivery' => 'تعذر التوصيل ⚠️',
        ];

        return [
            'type' => 'shipment_status_' . $this->status,
            'title' => $titles[$this->status] ?? 'تحديث حالة الشحنة',
            'body' => 'رقم التتبع: ' . $this->shipment->tracking_number,
            'shipment_id' => $this->shipment->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $messages = [
            'picked_up' => 'تم استلام شحنتك من قبل شركة الشحن.',
            'in_transit' => 'شحنتك في الطريق إليك.',
            'out_for_delivery' => 'شحنتك خرجت للتوصيل الآن.',
            'failed_delivery' => 'تعذر توصيل الشحنة، سنحاول مرة أخرى.',
        ];

        return (new MailMessage)
            ->subject('تحديث حالة الشحنة')
            ->line($messages[$this->status] ?? 'تم تحديث حالة الشحنة.')
            ->line('رقم التتبع: ' . $this->shipment->tracking_number)
            ->action('تتبع الشحنة', url('/shipment/track/' . $this->shipment->id));
    }
}