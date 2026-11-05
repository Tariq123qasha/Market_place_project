<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class FeaturedExpiredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $type,
        protected int $entityId
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $title = $this->type === 'product'
            ? 'انتهت فترة تمييز منتجك ⭐'
            : 'انتهت فترة تمييز متجرك 🏪';

        $body = $this->type === 'product'
            ? 'انتهت فترة تمييز أحد منتجاتك. جدد الآن للحفاظ على ظهوره.'
            : 'انتهت فترة تمييز متجرك. جدد الآن للحفاظ على أولويته.';

        return [
            'type' => 'featured_expired',
            'title' => $title,
            'body' => $body,
            'entity_type' => $this->type,
            'entity_id' => $this->entityId,
            'url' => route('branch.advertising.packages'),
        ];
    }
}