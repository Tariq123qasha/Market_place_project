<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnEscalated extends Notification implements ShouldQueue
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
            'title' => 'تصعيد طلب إرجاع 🚨',
            'message' => "تم تصعيد طلب الإرجاع #{$this->returnRequest->return_number}",
            'action_url' => route('admin.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تصعيد طلب إرجاع')
            ->line("تم تصعيد طلب الإرجاع رقم {$this->returnRequest->return_number}.")
            ->action('عرض الطلب', route('admin.returns.show', $this->returnRequest));
    }
}