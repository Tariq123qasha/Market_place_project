<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ReturnRequest $returnRequest) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'تم رفض طلب الإرجاع ❌',
            'message' => "تم رفض طلب الإرجاع #{$this->returnRequest->return_number}. السبب: {$this->returnRequest->branch_decision_reason}",
            'action_url' => route('customer.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم رفض طلب الإرجاع')
            ->line("تم رفض طلب الإرجاع رقم {$this->returnRequest->return_number}.")
            ->line("السبب: {$this->returnRequest->branch_decision_reason}")
            ->action('عرض التفاصيل', route('customer.returns.show', $this->returnRequest));
    }
}