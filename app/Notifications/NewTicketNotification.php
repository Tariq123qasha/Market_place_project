<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewTicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected SupportTicket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_ticket',
            'title' => 'تذكرة جديدة 🎫',
            'body' => "تذكرة #{$this->ticket->ticket_number}: {$this->ticket->subject}",
            'ticket_id' => $this->ticket->id,
            'url' => route('support.tickets.show', $this->ticket),
        ];
    }
}