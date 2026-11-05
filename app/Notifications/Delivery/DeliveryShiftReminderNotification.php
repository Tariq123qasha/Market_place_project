<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryAgentShift;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryShiftReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public DeliveryAgentShift $shift,
        public int $minutesUntilStart,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'delivery_shift_reminder',
            'title'      => 'تذكير بالوردية ⏰',
            'body'       => "ورديتك تبدأ خلال {$this->minutesUntilStart} دقيقة " .
                            "(من {$this->shift->planned_start} إلى {$this->shift->planned_end})",
            'action_url' => route('agent.shifts.index'),
            'shift_id'   => $this->shift->id,
        ];
    }
}