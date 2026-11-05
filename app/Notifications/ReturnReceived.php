<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ReturnReceived extends Notification implements ShouldQueue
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
            'title' => 'تم استلام المنتج المرتجع 📦',
            'message' => "تم استلام المنتج المرتجع للطلب #{$this->returnRequest->return_number}",
            'action_url' => route('branch.returns.show', $this->returnRequest),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم استلام المنتج المرتجع')
            ->line("تم استلام المنتج المرتجع للطلب #{$this->returnRequest->return_number}.")
            ->action('عرض التفاصيل', route('branch.returns.show', $this->returnRequest));
    }
}