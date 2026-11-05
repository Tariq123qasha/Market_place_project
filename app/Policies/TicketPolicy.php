<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class TicketPolicy
{
    /**
     * عرض التذكرة.
     */
    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->id === $ticket->user_id
            || $user->isSupportAgent()
            || $user->isAdmin();
    }

    /**
     * الرد على التذكرة.
     */
    public function reply(User $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== 'closed';
    }

    /**
     * تعيين تذكرة.
     */
    public function assign(User $user): bool
    {
        return $user->isSupportAgent() || $user->isAdmin();
    }

    /**
     * تصعيد تذكرة.
     */
    public function escalate(User $user, SupportTicket $ticket): bool
    {
        return $user->isSupportAgent() && $ticket->status !== 'escalated';
    }

    /**
     * إدارة الإعدادات (الأقسام، الموظفين).
     */
    public function manageSettings(User $user): bool
    {
        return $user->isAdmin();
    }
}