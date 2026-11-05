<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TicketResolvedNotification extends Notification implements ShouldQueue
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
            'type' => 'ticket_resolved',
            'title' => 'تم حل تذكرتك 🎉',
            'body' => "تم حل التذكرة #{$this->ticket->ticket_number}",
            'ticket_id' => $this->ticket->id,
            'url' => route('tickets.rate', $this->ticket),
        ];
    }
}