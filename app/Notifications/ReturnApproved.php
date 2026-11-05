<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnApproved extends Notification implements ShouldQueue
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
            'title' => 'تمت الموافقة على طلب الإرجاع ✅',
            'message' => "تمت الموافقة على طلب الإرجاع #{$this->returnRequest->return_number}. يرجى شحن المنتج.",
            'action_url' => route('customer.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تمت الموافقة على طلب الإرجاع')
            ->line("تمت الموافقة على طلب الإرجاع رقم {$this->returnRequest->return_number}.")
            ->line('يرجى إرسال المنتج خلال 7 أيام.')
            ->action('عرض التفاصيل', route('customer.returns.show', $this->returnRequest));
    }
}