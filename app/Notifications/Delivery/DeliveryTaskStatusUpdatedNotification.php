<?php

namespace App\Notifications\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Models\DeliveryTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DeliveryTaskStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $recipientType  'customer' | 'branch'
     */
    public function __construct(
        public DeliveryTask $task,
        public string $newStatus,
        public ?string $comment = null,
        public string $recipientType = 'customer',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $status = TaskStatus::tryFrom($this->newStatus);

        $labels = [
            'accepted'             => ['✅', 'تم قبول المهمة'],
            'heading_to_warehouse' => ['🏭', 'في الطريق للمستودع'],
            'at_warehouse'         => ['📦', 'في المستودع'],
            'picked_up'            => ['✅', 'تم استلام الطلب من المستودع'],
            'heading_to_customer'  => ['🛵', 'في الطريق للعميل'],
            'arrived_at_customer'  => ['📍', 'وصل للعميل'],
            'delivered'            => ['🎉', 'تم التسليم بنجاح'],
            'failed'               => ['⚠️', 'فشل التوصيل'],
            'postponed'            => ['⏸️', 'تم تأجيل التوصيل'],
            'returned_to_origin'   => ['↩️', 'الطلب قيد الإرجاع'],
            'cancelled'            => ['🚫', 'تم إلغاء المهمة'],
        ];

        $config = $labels[$this->newStatus] ?? ['ℹ️', $status?->label() ?? $this->newStatus];

        // ═══════════════════════════════════════════════════════════════
        // رابط الإجراء حسب المستقبِل
        // ═══════════════════════════════════════════════════════════════
        $actionUrl = match ($this->recipientType) {
            'branch'   => route('branch.shipments.index'),
            'customer' => route('orders.show', $this->task->order_id),
            default    => route('orders.show', $this->task->order_id),
        };

        // ═══════════════════════════════════════════════════════════════
        // نص الرسالة حسب المستقبِل
        // ═══════════════════════════════════════════════════════════════
        $body = $this->comment;

        if (!$body) {
            $body = match ($this->recipientType) {
                'branch' => "الطلب {$this->task->order?->order_number} — {$config[1]}",
                default  => "طلبك {$this->task->task_number} — {$config[1]}",
            };
        }

        return [
            'type'           => 'delivery_status_updated',
            'recipient_type' => $this->recipientType,
            'title'          => "{$config[0]} {$config[1]}",
            'body'           => $body,
            'action_url'     => $actionUrl,
            'task_id'        => $this->task->id,
            'order_id'       => $this->task->order_id,
            'new_status'     => $this->newStatus,
        ];
    }
}