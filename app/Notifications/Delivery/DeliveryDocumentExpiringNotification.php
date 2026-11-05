<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryDocumentExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public DeliveryAgent $agent,
        public array $expiring,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $critical = collect($this->expiring)->where('critical', true)->count();
        $title = $critical > 0
            ? '⚠️ وثائق منتهية قريباً — تصرف فوري'
            : '📋 وثائق تحتاج تحديث';

        return [
            'type'       => 'delivery_document_expiring',
            'title'      => $title,
            'body'       => 'الوثائق: ' . implode(', ', array_column($this->expiring, 'name')),
            'action_url' => route('agent.profile.edit'),
            'documents'  => $this->expiring,
        ];
    }
}