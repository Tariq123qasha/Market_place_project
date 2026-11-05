<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TicketRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected SupportTicket $ticket,
        protected TicketReply $reply
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'ticket_replied',
            'title' => 'رد جديد على تذكرتك 💬',
            'body' => "تم الرد على التذكرة #{$this->ticket->ticket_number}",
            'ticket_id' => $this->ticket->id,
            'reply_id' => $this->reply->id,
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}