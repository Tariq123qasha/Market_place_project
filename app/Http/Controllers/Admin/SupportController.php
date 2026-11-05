<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportAgent;
use App\Models\SupportDepartment;
use App\Models\SupportTicket;
use App\Services\SupportAgentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(protected SupportAgentService $agentService) {}

    /**
     * إحصائيات الدعم.
     */
    public function dashboard(): View
    {
        $stats = [
            'total_tickets' => SupportTicket::count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'urgent_tickets' => SupportTicket::where('priority', 'urgent')
                ->whereIn('status', ['open', 'in_progress'])->count(),
            'late_tickets' => SupportTicket::whereNull('first_response_at')
                ->where('created_at', '<', now()->subHours(24))
                ->count(),
        ];

        return view('admin.support.dashboard', compact('stats'));
    }

    /**
     * عرض جميع التذاكر.
     */
    public function tickets(Request $request): View
    {
        $tickets = SupportTicket::with(['user', 'assignedAgent'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->search, fn($q) => $q->where('subject', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('admin.support.tickets', compact('tickets'));
    }

    /**
     * عرض تفاصيل تذكرة.
     */
    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['replies.user', 'activities.user', 'order', 'product', 'assignedAgent']);

        return view('admin.support.ticket-show', compact('ticket'));
    }

    /**
     * إدارة موظفي الدعم.
     */
    public function agents(): View
    {
        $agents = SupportAgent::with('user')->get();
        return view('admin.support.agents', compact('agents'));
    }

    /**
     * إنشاء موظف دعم.
     */
    public function storeAgent(Request $request): RedirectResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'departments' => 'nullable|array',
        ]);

        $user = \App\Models\User::findOrFail($request->user_id);

        $this->agentService->create($user, $request->departments ?? []);

        return back()->with('success', 'تم إضافة موظف الدعم');
    }

    /**
     * تفعيل/تعطيل موظف.
     */
    public function toggleAgent(SupportAgent $agent): RedirectResponse
    {
        $this->agentService->toggleActive($agent);
        return back()->with('success', 'تم تغيير حالة الموظف');
    }

    /**
     * إدارة الأقسام.
     */
    public function departments(): View
    {
        $departments = SupportDepartment::all();
        return view('admin.support.departments', compact('departments'));
    }

    /**
     * إنشاء قسم.
     */
    public function storeDepartment(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:50|unique:support_departments,code',
        ]);

        SupportDepartment::create($request->all());

        return back()->with('success', 'تم إنشاء القسم');
    }
}