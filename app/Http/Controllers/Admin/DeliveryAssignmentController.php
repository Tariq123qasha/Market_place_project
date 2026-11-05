<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Delivery\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\Admin\ManualAssignRequest;
use App\Models\DeliveryAgent;
use App\Models\DeliveryTask;
use App\Services\Delivery\AssignmentEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryAssignmentController extends Controller
{
    public function __construct(protected AssignmentEngine $engine) {}

    /**
     * صفحة المهام غير المُسندة.
     */
    /**
 * صفحة المهام غير المُسندة (تشمل الحالات النشطة للإسناد).
 */
public function index(Request $request): View
{
    $tasks = DeliveryTask::whereIn('status', [
        TaskStatus::PENDING_ASSIGNMENT->value,
        TaskStatus::OFFERED_TO_AGENT->value,   // ✅ جديد — الأهم
        TaskStatus::REJECTED->value,
        TaskStatus::EXPIRED_OFFER->value,
    ])
        ->when($request->status, fn ($q) => $q->where('status', $request->status))
        ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
        ->when($request->branch_id, fn ($q) => $q->where('branch_id', $request->branch_id))
        ->with([
            'order',
            'customer.user',
            'branch',
            'currentOfferedAgent.user',   // ✅ لعرض اسم المندوب المعروض عليه
        ])
        ->orderByRaw("
            CASE status
                WHEN 'pending_assignment' THEN 1
                WHEN 'expired_offer' THEN 2
                WHEN 'rejected' THEN 3
                WHEN 'offered_to_agent' THEN 4
                ELSE 5
            END
        ")
        ->orderByDesc('created_at')
        ->paginate(20)
        ->withQueryString();

    // إحصائيات سريعة
    $stats = [
        'pending' => DeliveryTask::where('status', TaskStatus::PENDING_ASSIGNMENT->value)->count(),
        'offered' => DeliveryTask::where('status', TaskStatus::OFFERED_TO_AGENT->value)->count(),
        'rejected' => DeliveryTask::where('status', TaskStatus::REJECTED->value)->count(),
        'expired' => DeliveryTask::where('status', TaskStatus::EXPIRED_OFFER->value)->count(),
    ];

    return view('admin.delivery.assignments.index', compact('tasks', 'stats'));
}

    /**
     * المندوبون المقترحون لمهمة (JSON).
     */
    public function suggest(DeliveryTask $task): JsonResponse
{
    // ✅ استخدام قيمة ديناميكية
    $limit = (int) config('delivery.assignment_suggestions_limit', 5);

    $suggestions = $this->engine->suggestAgents($task, $limit);

    return response()->json([
        'task_id'     => $task->id,
        'suggestions' => $suggestions->map(fn ($s) => [
            'agent_id'     => $s['agent']->id,
            'name'         => $s['agent']->short_name ?: $s['agent']->full_name,
            'rating'       => $s['agent']->rating_avg,
            'current_load' => $s['agent']->current_load,
            'status'       => $s['agent']->status->value,
            'workload'     => $s['agent']->workload->value,
            'score'        => $s['score'],
            'reason'       => $s['reason'],
        ]),
    ]);
}

   public function assign(ManualAssignRequest $request, DeliveryTask $task)
{
    $agent = DeliveryAgent::findOrFail($request->agent_id);

    try {
        $this->engine->manualAssign($task, $agent, auth()->id());
        
        // ✅ احصل على الحالة الجديدة بعد الإسناد
        $task->refresh();
        $newStatus = $task->status->value;
        
        // هل ستختفي المهمة من القائمة (خارج الفلتر)؟
        $shouldRemove = !in_array($newStatus, [
            'pending_assignment',
            'offered_to_agent',
            'rejected',
            'expired_offer',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'            => true,
                'message'            => 'تم إسناد المهمة للمندوب بنجاح',
                'task_id'            => $task->id,
                'agent_id'           => $agent->id,
                'new_status'         => $newStatus,
                'new_status_label'   => $task->status->label(),
                'should_remove'      => $shouldRemove,
            ], 200);
        }

        return back()->with('success', 'تم الإسناد بنجاح');

    } catch (\Throwable $e) {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    /**
     * إسناد جماعي.
     */
    public function bulkAssign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'task_ids'   => ['required', 'array', 'min:1'],
            'task_ids.*' => ['exists:delivery_tasks,id'],
            'agent_ids'  => ['required', 'array', 'min:1'],
            'agent_ids.*' => ['exists:delivery_agents,id'],
        ]);

        $tasks = DeliveryTask::whereIn('id', $data['task_ids'])->get();
        $agents = DeliveryAgent::whereIn('id', $data['agent_ids'])->get();

        $assigned = 0;
        $agentIndex = 0;

        foreach ($tasks as $task) {
            if ($task->agent_id) continue;

            $agent = $agents[$agentIndex % $agents->count()];
            try {
                $this->engine->manualAssign($task, $agent, auth()->id());
                $assigned++;
                $agentIndex++;
            } catch (\Throwable $e) {
                // تجاهل + سجّل
            }
        }

        return back()->with('success', "تم إسناد {$assigned} مهمة");
    }

    /**
     * إعادة إسناد.
     */
    public function reassign(Request $request, DeliveryTask $task): RedirectResponse
    {
        $request->validate([
            'agent_id' => ['required', 'exists:delivery_agents,id'],
        ]);

        try {
            $agent = DeliveryAgent::findOrFail($request->agent_id);

            $task->update([
                'agent_id'          => null,
                'assignment_method' => 'reassigned',
                'assigned_at'       => null,
                'accepted_at'       => null,
                'status'            => TaskStatus::PENDING_ASSIGNMENT->value,
            ]);

            $this->engine->manualAssign($task->fresh(), $agent, auth()->id());

            return back()->with('success', 'تم إعادة الإسناد');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}