<?php

namespace App\Services;

use App\Models\SupportAgent;
use App\Models\SupportTicket;
use App\Models\User;

class SupportAgentService
{
    /**
     * إنشاء موظف دعم جديد.
     */
    public function create(User $user, array $departments = []): SupportAgent
    {
        return SupportAgent::create([
            'user_id' => $user->id,
            'departments' => $departments ?: null,
            'status' => 'offline',
            'is_active' => true,
        ]);
    }

    /**
     * تحديث حالة الموظف.
     */
    public function updateStatus(SupportAgent $agent, string $status): void
    {
        $agent->update([
            'status' => $status,
            'last_active_at' => now(),
        ]);
    }

    /**
     * تحديث أقسام الموظف.
     */
    public function updateDepartments(SupportAgent $agent, array $departments): void
    {
        $agent->update(['departments' => $departments]);
    }

    /**
     * إحصائيات الموظف.
     */
    public function getStatistics(SupportAgent $agent): array
    {
        // ✅ التذاكر المفتوحة تشمل كل الحالات النشطة
        $openTickets = SupportTicket::where('assigned_to', $agent->user_id)
            ->whereIn('status', ['open', 'in_progress', 'waiting_customer', 'waiting_branch'])
            ->count();

        // ✅ التذاكر المحلولة تُحسب من الجدول الفعلي وليس من عمود قديم
        $resolvedTickets = SupportTicket::where('assigned_to', $agent->user_id)
            ->whereIn('status', ['resolved', 'closed'])
            ->count();

        // ✅ حساب متوسط زمن الاستجابة بطريقة متوافقة مع SQLite و MySQL
        $avgResponseTime = SupportTicket::where('assigned_to', $agent->user_id)
            ->whereNotNull('first_response_at')
            ->get(['created_at', 'first_response_at'])
            ->map(function ($ticket) {
                return $ticket->created_at->diffInMinutes($ticket->first_response_at);
            })
            ->avg();

        $avgResponseTime = $avgResponseTime ? round($avgResponseTime) : 0;

        return [
            'open_tickets' => $openTickets,
            'resolved_tickets' => $resolvedTickets,
            'average_rating' => $agent->average_rating,
            'average_response_time_minutes' => $avgResponseTime,
        ];
    }

    /**
     * تفعيل/تعطيل موظف.
     */
    public function toggleActive(SupportAgent $agent): void
    {
        $agent->update(['is_active' => !$agent->is_active]);
    }
}