<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReturnRequestCreated extends Notification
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
            'type'          => 'return_request_created',
            'title'         => '📦 طلب إرجاع جديد',
            'body'          => "طلب إرجاع {$this->returnRequest->return_number} للمنتج: {$this->returnRequest->product->name}",
            'return_id'     => $this->returnRequest->id,
            'return_number' => $this->returnRequest->return_number,
            'action_url'    => route('branch.returns.show', $this->returnRequest),
            'created_at'    => now()->toIso8601String(),
        ];
    }
}