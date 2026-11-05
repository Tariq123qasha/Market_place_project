<?php

namespace App\Notifications\Delivery;

use App\Models\DeliveryCommission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliveryCommissionReleasedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DeliveryCommission $commission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'        => 'delivery_commission_released',
            'title'       => 'تم تحرير عمولة 💰',
            'body'        => "مبلغ {$this->commission->amount} ر.س — {$this->commission->description}",
            'action_url'  => route('agent.wallet.index'),
            'commission_id' => $this->commission->id,
            'amount'      => (float) $this->commission->amount,
        ];
    }
}