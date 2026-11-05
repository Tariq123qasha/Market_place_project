<?php

namespace App\Console\Commands;

use App\Models\SupportTicket;
use App\Models\SupportAgent;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class NotifyLateTickets extends Command
{
    protected $signature = 'tickets:notify-late';
    protected $description = 'إرسال تنبيهات للتذاكر التي تجاوزت 48 ساعة بدون معالجة';

    public function handle(NotificationService $notificationService): int
    {
        $tickets = SupportTicket::whereNull('first_response_at')
            ->where('created_at', '<', now()->subHours(48))
            ->whereIn('status', ['open', 'in_progress'])
            ->get();

        foreach ($tickets as $ticket) {
            // إشعار الموظف المعين
            if ($ticket->assigned_to) {
                $agent = SupportAgent::where('user_id', $ticket->assigned_to)->first();
                if ($agent && $agent->user) {
                    $notificationService->send(
                        $agent->user,
                        'late_ticket',
                        'تذكرة متأخرة ⚠️',
                        "التذكرة #{$ticket->ticket_number} تجاوزت 48 ساعة بدون رد",
                        ['ticket_id' => $ticket->id],
                        route('support.tickets.show', $ticket)
                    );
                }
            }

            // إشعار جميع الموظفين النشطين
            $activeAgents = SupportAgent::where('is_active', true)->with('user')->get();
            foreach ($activeAgents as $agent) {
                if ($agent->user && $agent->user_id !== $ticket->assigned_to) {
                    $notificationService->send(
                        $agent->user,
                        'late_ticket',
                        'تذكرة متأخرة تتطلب اهتماماً ⚠️',
                        "التذكرة #{$ticket->ticket_number} غير معالجة منذ 48 ساعة",
                        ['ticket_id' => $ticket->id],
                        route('support.tickets.show', $ticket)
                    );
                }
            }
        }

        $this->info("تم إرسال تنبيهات لـ {$tickets->count()} تذكرة متأخرة.");

        return self::SUCCESS;
    }
}