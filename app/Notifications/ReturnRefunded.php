<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnRefunded extends Notification implements ShouldQueue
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
            'title' => 'تم استرداد المبلغ 💰',
            'message' => "تم استرداد مبلغ {$this->returnRequest->refund_amount} ر.س لطلب الإرجاع #{$this->returnRequest->return_number}",
            'action_url' => route('customer.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم استرداد المبلغ')
            ->line("تم استرداد مبلغ {$this->returnRequest->refund_amount} ر.س")
            ->action('عرض التفاصيل', route('customer.returns.show', $this->returnRequest));
    }
}