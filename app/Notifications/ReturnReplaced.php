<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnReplaced extends Notification implements ShouldQueue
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
            'title' => 'تم استبدال المنتج 🔄',
            'message' => "تم استبدال المنتج لطلب #{$this->returnRequest->return_number}",
            'action_url' => route('customer.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم استبدال المنتج')
            ->line("تم استبدال المنتج لطلب {$this->returnRequest->return_number}.")
            ->action('عرض التفاصيل', route('customer.returns.show', $this->returnRequest));
    }
}