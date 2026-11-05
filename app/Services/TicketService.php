<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Exceptions\TicketException;
use App\Models\SupportAgent;
use App\Models\SupportTicket;
use App\Models\TicketActivityLog;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * إنشاء تذكرة جديدة.
     */
    public function create(array $data, User $user): SupportTicket
    {
        return DB::transaction(function () use ($data, $user) {
            $ticket = SupportTicket::create([
                'ticket_number' => $this->generateTicketNumber(),
                'user_id' => $user->id,
                'user_type' => $user->user_type,
                'type' => $data['type'],
                'department' => $data['department'] ?? 'general',
                'priority' => $data['priority'] ?? 'medium',
                'subject' => $data['subject'],
                'description' => $data['description'],
                'order_id' => $data['order_id'] ?? null,
                'sub_order_id' => $data['sub_order_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'status' => TicketStatus::OPEN->value,
            ]);

            // تسجيل النشاط
            $this->logActivity($ticket, $user, 'created', null, 'open', 'تم إنشاء التذكرة');

            // رد تلقائي
            $this->sendAutoReply($ticket);

            // إشعار فريق الدعم
            $this->notifySupportTeam($ticket);

            return $ticket;
        });
    }

    /**
     * إرسال رد تلقائي عند الإنشاء.
     */
    protected function sendAutoReply(SupportTicket $ticket): void
    {
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $ticket->user_id,
            'user_type' => 'support',
            'content' => "تم استلام تذكرتك رقم #{$ticket->ticket_number}.\nسنقوم بمراجعتها والرد عليك خلال 24 ساعة.",
            'is_internal_note' => false,
        ]);
    }

    /**
     * إشعار فريق الدعم.
     */
    protected function notifySupportTeam(SupportTicket $ticket): void
    {
        $agents = SupportAgent::where('is_active', true)
            ->where(function ($q) use ($ticket) {
                $q->whereJsonContains('departments', $ticket->department)
                  ->orWhereNull('departments');
            })
            ->with('user')
            ->get();

        foreach ($agents as $agent) {
            if ($agent->user) {
                $this->notificationService->send(
                    $agent->user,
                    'new_ticket',
                    'تذكرة جديدة 🎫',
                    "تذكرة #{$ticket->ticket_number}: {$ticket->subject}",
                    ['ticket_id' => $ticket->id],
                    route('support.tickets.show', $ticket)
                );
            }
        }
    }

    /**
     * تعيين تذكرة لموظف.
     */
    public function assign(SupportTicket $ticket, SupportAgent $agent, ?User $assigner = null): void
    {
        $oldAssignee = $ticket->assigned_to;

        $ticket->update([
            'assigned_to' => $agent->user_id,
            'assigned_at' => now(),
            'status' => $ticket->status === TicketStatus::OPEN->value
                ? TicketStatus::IN_PROGRESS->value
                : $ticket->status,
        ]);

        // تسجيل النشاط
        $this->logActivity(
            $ticket,
            $assigner ?? auth()->user(),
            'assigned',
            $oldAssignee ? User::find($oldAssignee)?->full_name : 'غير معين',
            $agent->user->full_name,
            'تم تعيين التذكرة'
        );

        // إشعار الموظف
        $this->notificationService->send(
            $agent->user,
            'ticket_assigned',
            'تم تعيين تذكرة لك 🎯',
            "تم تعيين التذكرة #{$ticket->ticket_number} لك",
            ['ticket_id' => $ticket->id],
            route('support.tickets.show', $ticket)
        );
    }

    /**
     * تعيين التذكرة للموظف الحالي.
     */
    public function assignToMe(SupportTicket $ticket, User $agentUser): void
    {
        $agent = SupportAgent::where('user_id', $agentUser->id)->first();
        if (!$agent) {
            throw TicketException::cannotAssign();
        }

        $this->assign($ticket, $agent, $agentUser);
    }

    /**
     * إضافة رد على تذكرة.
     */
    public function reply(
        SupportTicket $ticket,
        string $content,
        User $user,
        array $attachments = [],
        bool $isInternal = false
    ): TicketReply {
        if ($ticket->status === TicketStatus::CLOSED->value) {
            throw TicketException::alreadyClosed();
        }

        $reply = $ticket->replies()->create([
            'user_id' => $user->id,
            'user_type' => $this->determineUserType($user),
            'content' => $content,
            'attachments' => $attachments ?: null,
            'is_internal_note' => $isInternal,
        ]);

        // تحديث حالة التذكرة بناءً على المرسل
        $newStatus = $this->determineStatusAfterReply($ticket, $user);
        if ($newStatus !== $ticket->status) {
            $oldStatus = $ticket->status;
            $ticket->update(['status' => $newStatus]);

            $this->logActivity(
                $ticket,
                $user,
                'status_changed',
                $oldStatus,
                $newStatus,
                'تغيير الحالة بعد الرد'
            );
        }

        // تسجيل أول رد من الدعم
        if (!$ticket->first_response_at && in_array($reply->user_type, ['support', 'admin'])) {
            $ticket->update(['first_response_at' => now()]);
        }

        // إشعار صاحب التذكرة (إذا لم يكن الرد داخليًا)
        if (!$isInternal && $ticket->user_id !== $user->id) {
            $this->notificationService->send(
                $ticket->user,
                'ticket_replied',
                'رد جديد على تذكرتك 💬',
                "تم الرد على التذكرة #{$ticket->ticket_number}",
                ['ticket_id' => $ticket->id],
                route('tickets.show', $ticket)
            );
        }

        return $reply;
    }

    /**
     * تغيير حالة التذكرة.
     */
    public function changeStatus(SupportTicket $ticket, string $newStatus, ?User $user = null, ?string $note = null): void
    {
        $oldStatus = $ticket->status;

        $ticket->update(['status' => $newStatus]);

        // تحديث التواريخ الخاصة
        match ($newStatus) {
            TicketStatus::RESOLVED->value => $ticket->update(['resolved_at' => now()]),
            TicketStatus::CLOSED->value => $ticket->update(['closed_at' => now()]),
            default => null,
        };

        $this->logActivity(
            $ticket,
            $user ?? auth()->user(),
            'status_changed',
            $oldStatus,
            $newStatus,
            $note ?? 'تغيير حالة التذكرة'
        );

        // إشعار صاحب التذكرة
        if (in_array($newStatus, [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])) {
            $this->notificationService->send(
                $ticket->user,
                'ticket_status_changed',
                'تحديث حالة التذكرة ✅',
                "تم تغيير حالة التذكرة #{$ticket->ticket_number} إلى " . TicketStatus::from($newStatus)->label(),
                ['ticket_id' => $ticket->id],
                route('tickets.show', $ticket)
            );
        }
    }

    /**
     * تصعيد التذكرة.
     */
    public function escalate(SupportTicket $ticket, string $reason, ?User $user = null): void
    {
        $ticket->update([
            'status' => TicketStatus::ESCALATED->value,
            'escalated_at' => now(),
            'escalation_reason' => $reason,
        ]);

        $this->logActivity(
            $ticket,
            $user ?? auth()->user(),
            'escalated',
            null,
            'escalated',
            $reason
        );
    }

    /**
     * إغلاق التذكرة مع طلب تقييم.
     */
    public function close(SupportTicket $ticket, ?User $user = null, ?string $resolution = null): void
    {
        $this->changeStatus($ticket, TicketStatus::RESOLVED->value, $user, $resolution ?? 'تم حل التذكرة');

        $this->notificationService->send(
            $ticket->user,
            'ticket_resolved',
            'تم حل تذكرتك 🎉',
            "تم حل التذكرة #{$ticket->ticket_number}. يرجى تقييم خدمة الدعم.",
            ['ticket_id' => $ticket->id],
            route('tickets.rate', $ticket)
        );
    }

    /**
     * تقييم التذكرة.
     */
    public function rate(SupportTicket $ticket, int $rating, ?string $comment = null): void
    {
        $ticket->update([
            'rating' => $rating,
            'rating_comment' => $comment,
            'rated_at' => now(),
        ]);

        // تحديث إحصائيات الموظف
        if ($ticket->assigned_to) {
            $agent = SupportAgent::where('user_id', $ticket->assigned_to)->first();
            if ($agent) {
                $totalResolved = $agent->total_tickets_resolved;
                $currentAvg = $agent->average_rating;

                $newAvg = (($currentAvg * $totalResolved) + $rating) / ($totalResolved + 1);

                $agent->update([
                    'total_tickets_resolved' => $totalResolved + 1,
                    'average_rating' => round($newAvg, 2),
                ]);
            }
        }
    }

    /**
     * توليد رقم تذكرة.
     */
    protected function generateTicketNumber(): string
    {
        $year = date('Y');
        $count = SupportTicket::whereYear('created_at', $year)->count() + 1;
        return "TKT-{$year}-" . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * تحديد نوع المستخدم.
     */
    protected function determineUserType(User $user): string
    {
        if ($user->isSupportAgent()) return 'support';
        if ($user->isAdmin()) return 'admin';
        return $user->user_type;
    }

    /**
     * تحديد الحالة بعد الرد.
     */
    protected function determineStatusAfterReply(SupportTicket $ticket, User $user): string
    {
        $userType = $this->determineUserType($user);

        return match ($userType) {
            'customer', 'branch' => in_array($ticket->status, [
                TicketStatus::WAITING_CUSTOMER->value,
                TicketStatus::WAITING_BRANCH->value,
            ]) ? TicketStatus::IN_PROGRESS->value : $ticket->status,
            'support', 'admin' => TicketStatus::WAITING_CUSTOMER->value,
            default => $ticket->status,
        };
    }

    /**
     * تسجيل نشاط.
     */
    protected function logActivity(SupportTicket $ticket, User $user, string $action, $oldValue = null, $newValue = null, ?string $details = null): void
    {
        TicketActivityLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'details' => $details,
        ]);
    }
}