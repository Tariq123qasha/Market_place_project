<?php

namespace App\Console\Commands;

use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Enums\TicketStatus;
use Illuminate\Console\Command;

class AutoCloseInactiveTickets extends Command
{
    protected $signature = 'tickets:auto-close-inactive';
    protected $description = 'إغلاق التذاكر غير النشطة تلقائياً بعد 7 أيام';

    public function handle(): int
    {
        $count = 0;

        SupportTicket::where('status', TicketStatus::WAITING_CUSTOMER->value)
            ->where('updated_at', '<', now()->subDays(7))
            ->chunk(100, function ($tickets) use (&$count) {
                foreach ($tickets as $ticket) {
                    $ticket->update([
                        'status' => TicketStatus::CLOSED->value,
                        'closed_at' => now(),
                    ]);

                    TicketReply::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $ticket->user_id,
                        'user_type' => 'support',
                        'content' => 'تم إغلاق التذكرة تلقائياً لعدم وجود رد خلال 7 أيام.',
                        'is_internal_note' => false,
                    ]);

                    $count++;
                }
            });

        $this->info("تم إغلاق {$count} تذكرة غير نشطة.");

        return self::SUCCESS;
    }
}