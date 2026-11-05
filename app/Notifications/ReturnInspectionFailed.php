<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReturnInspectionFailed extends Notification
{
    use Queueable;

    public function __construct(
        public ReturnRequest $returnRequest
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type'       => 'return_inspection_failed',
            'title'      => '⚠️ فشل فحص المنتج',
            'body'       => "لم يجتز المنتج المرتجع {$this->returnRequest->return_number} الفحص. السبب: " . ($this->returnRequest->inspection_notes ?? 'غير محدد'),
            'return_id'  => $this->returnRequest->id,
            'action_url' => route('customer.returns.show', $this->returnRequest),
            'created_at' => now()->toIso8601String(),
        ];
    }
}