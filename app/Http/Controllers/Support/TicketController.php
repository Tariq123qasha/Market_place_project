<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\SupportAgent;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\SupportAgentService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        protected TicketService $ticketService,
        protected SupportAgentService $agentService
    ) {}

    /**
     * لوحة الدعم الرئيسية.
     */
    public function dashboard(): View
    {
        $agent = SupportAgent::where('user_id', auth()->id())->first();
        $stats = $agent ? $this->agentService->getStatistics($agent) : null;

        // ✅ عرض التذاكر غير المعينة + التذاكر المعينة للموظف الحالي
        $tickets = SupportTicket::with(['user', 'assignedAgent'])
            ->where(function ($q) use ($agent) {
                $q->whereNull('assigned_to');
                if ($agent) {
                    $q->orWhere('assigned_to', $agent->user_id);
                }
            })
            ->latest()
            ->take(10)
            ->get();

        return view('support.dashboard', compact('stats', 'tickets'));
    }

    /**
     * عرض جميع التذاكر مع فلاتر.
     */
    public function index(Request $request): View
    {
        $tickets = SupportTicket::with(['user', 'assignedAgent'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->department, fn($q) => $q->where('department', $request->department))
            ->when($request->search, fn($q) => $q->where('subject', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('support.tickets.index', compact('tickets'));
    }

    /**
     * عرض تفاصيل تذكرة.
     */
    public function show(SupportTicket $ticket): View
    {
        $this->authorizeTicket($ticket);

        $ticket->load(['replies.user', 'activities.user', 'order', 'product', 'assignedAgent']);

        $agents = SupportAgent::with('user')->where('is_active', true)->get();

        return view('support.tickets.show', compact('ticket', 'agents'));
    }

    /**
     * تعيين التذكرة للموظف الحالي.
     */
    public function assignToMe(SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        try {
            $this->ticketService->assignToMe($ticket, auth()->user());
            return back()->with('success', 'تم تعيين التذكرة لك');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إعادة تعيين التذكرة لموظف آخر.
     */
    public function reassign(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'agent_id' => 'required|exists:support_agents,id',
        ]);

        $agent = SupportAgent::findOrFail($request->agent_id);

        $this->ticketService->assign($ticket, $agent, auth()->user());

        return back()->with('success', 'تم إعادة تعيين التذكرة');
    }

    /**
     * تغيير حالة تذكرة.
     */
    public function changeStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'status' => 'required|in:open,in_progress,waiting_customer,waiting_branch,escalated,resolved,closed',
            'note' => 'nullable|string|max:500',
        ]);

        $this->ticketService->changeStatus($ticket, $request->status, auth()->user(), $request->note);

        return back()->with('success', 'تم تغيير حالة التذكرة');
    }

    /**
     * تغيير أولوية تذكرة.
     */
    public function changePriority(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        if ($request->priority === 'urgent' && !auth()->user()->isAdmin() && !auth()->user()->isSupportAgent()) {
            return back()->with('error', 'لا يمكنك تعيين أولوية عاجلة');
        }

        $ticket->update(['priority' => $request->priority]);

        return back()->with('success', 'تم تغيير أولوية التذكرة');
    }

    /**
     * تغيير قسم تذكرة.
     */
    public function changeDepartment(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'department' => 'required|in:orders,payments,shipping,products,technical,general',
        ]);

        $ticket->update(['department' => $request->department]);

        return back()->with('success', 'تم تغيير قسم التذكرة');
    }

    /**
     * إضافة رد.
     */
    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'content' => 'required|string',
            'is_internal' => 'nullable|boolean',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets', 'public');
                $attachments[] = asset('storage/' . $path);
            }
        }

        $this->ticketService->reply(
            $ticket,
            $request->content,
            auth()->user(),
            $attachments,
            $request->boolean('is_internal')
        );

        return back()->with('success', 'تم إرسال الرد');
    }

    /**
     * تصعيد تذكرة.
     */
    public function escalate(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->ticketService->escalate($ticket, $request->reason, auth()->user());

        return back()->with('success', 'تم تصعيد التذكرة');
    }

    /**
     * تحقق مخصص: يسمح لصاحب التذكرة أو المشرف أو وكيل الدعم.
     */
    private function authorizeTicket(SupportTicket $ticket): void
    {
        $user = auth()->user();

        $isOwner = $ticket->user_id === $user->id;
        $isAdmin = $user->isAdmin();
        $isSupport = $user->isSupportAgent();

        if (!$isOwner && !$isAdmin && !$isSupport) {
            abort(403, 'غير مصرح لك بالوصول لهذه التذكرة');
        }
    }
}