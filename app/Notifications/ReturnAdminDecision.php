<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReturnAdminDecision extends Notification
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
        $decision = $this->returnRequest->status === 'rejected' ? 'رفض' : 'موافقة';
        $icon = $decision === 'رفض' ? '❌' : '✅';

        return [
            'type'       => 'return_admin_decision',
            'title'      => "{$icon} قرار المشرف على طلب الإرجاع",
            'body'       => "قرار المشرف: {$decision}. " . ($this->returnRequest->admin_decision ?? ''),
            'return_id'  => $this->returnRequest->id,
            'decision'   => $decision,
            'action_url' => route('customer.returns.show', $this->returnRequest),
            'created_at' => now()->toIso8601String(),
        ];
    }
}