<?php

namespace App\Http\Controllers\Agent;

use App\Enums\Delivery\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\Agent\AcceptTaskRequest;
use App\Http\Requests\Delivery\Agent\InitiateRtoRequest;
use App\Http\Requests\Delivery\Agent\PostponeTaskRequest;
use App\Http\Requests\Delivery\Agent\RecordAttemptRequest;
use App\Http\Requests\Delivery\Agent\RejectTaskRequest;
use App\Http\Requests\Delivery\Agent\UpdateTaskStatusRequest;
use App\Models\DeliveryAttempt;
use App\Models\DeliveryTask;
use App\Services\Delivery\AssignmentEngine;
use App\Services\Delivery\DeliveryRtoService;
use App\Services\Delivery\DeliveryTaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        protected DeliveryTaskService $taskService,
        protected AssignmentEngine $assignment,
        protected DeliveryRtoService $rtoService,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ كشف طلبات AJAX / JSON
     */
    protected function wantsJson(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson() || $request->expectsJson();
    }

    // ═══════════════════════════════════════════════════════════════
    // 1. Index — قائمة مهامي
    // ═══════════════════════════════════════════════════════════════

    public function index(Request $request): View
    {
        $agent = auth()->user()->deliveryAgent;

        if (!$agent) {
            abort(403, 'حساب المندوب غير مُهيَّأ.');
        }

        $perPage = (int) config('agent.tasks_per_page', 15);
        $perPage = max(5, min(100, $perPage));

        $query = DeliveryTask::where('agent_id', $agent->id)
            ->with([
                'order',
                'subOrder',
                'customer.user',
                'deliveryAddress',
                'pickupWarehouse',
            ]);

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->get('priority')) {
            $query->where('priority', $priority);
        }

        if ($from = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('task_number', 'like', "%{$search}%")
                  ->orWhereHas('customer.user', function ($sq) use ($search) {
                      $sq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $tasks = $query
            ->orderByRaw("
                CASE status
                    WHEN 'accepted' THEN 1
                    WHEN 'picked_up' THEN 2
                    WHEN 'heading_to_customer' THEN 3
                    WHEN 'arrived_at_customer' THEN 4
                    WHEN 'at_warehouse' THEN 5
                    WHEN 'heading_to_warehouse' THEN 6
                    WHEN 'postponed' THEN 7
                    WHEN 'failed' THEN 8
                    WHEN 'delivered' THEN 9
                    WHEN 'returned_to_origin' THEN 10
                    ELSE 11
                END
            ")
            ->orderByDesc('priority')
            ->orderBy('due_at')
            ->paginate($perPage)
            ->withQueryString();

        $stats = $this->getAgentStats($agent);

        return view('agent.tasks.index', compact('tasks', 'agent', 'stats'));
    }

    // ═══════════════════════════════════════════════════════════════
    // 2. Available — المهام المتاحة للإسناد الذاتي
    // ═══════════════════════════════════════════════════════════════

    public function available(Request $request): View
    {
        $agent = auth()->user()->deliveryAgent;

        if (!$agent) {
            abort(403, 'حساب المندوب غير مُهيَّأ.');
        }

        $availableLimit     = (int) config('delivery.available_tasks_limit', 50);
        $maxConcurrentTasks = (int) config('delivery.max_concurrent_tasks', 5);
        $maxDailySelfAssign = (int) config('delivery.max_self_assign_daily', 30);

        $agentAtMaxCapacity = $agent->current_load >= $maxConcurrentTasks;
        $agentOnline        = $agent->presence->value === 'online';
        $agentInShift       = (bool) $agent->in_shift;
        $agentAvailable     = $agent->workload->value === 'available';

        $todaySelfAssigns = DeliveryTask::where('agent_id', $agent->id)
            ->where('assignment_method', 'self')
            ->whereDate('created_at', today())
            ->count();

        $agentAtDailyLimit = $todaySelfAssigns >= $maxDailySelfAssign;

        $canSelfAssign = $agentOnline
            && $agentInShift
            && $agentAvailable
            && !$agentAtMaxCapacity
            && !$agentAtDailyLimit;

        $tasks = collect();

        if ($canSelfAssign) {
            $tasks = DeliveryTask::query()
                ->where('status', TaskStatus::PENDING_ASSIGNMENT->value)
                ->whereNull('agent_id')
                ->where('branch_id', $agent->branch_id)
                ->when($agent->primary_warehouse_id, function ($q) use ($agent) {
                    $branchWarehouseIds = \App\Models\Warehouse::where('branch_id', $agent->branch_id)
                        ->where('is_active', true)
                        ->pluck('id')
                        ->toArray();

                    $allowedWarehouseIds = array_unique(array_merge(
                        [$agent->primary_warehouse_id],
                        $branchWarehouseIds
                    ));

                    $q->whereIn('pickup_warehouse_id', $allowedWarehouseIds);
                })
                ->where(function ($q) use ($agent) {
                    $q->whereNull('current_offered_agent_id')
                      ->orWhere('current_offered_agent_id', $agent->id)
                      ->orWhere(function ($sq) {
                          $sq->whereNotNull('current_offer_expires_at')
                             ->where('current_offer_expires_at', '<', now());
                      });
                })
                ->with([
                    'order',
                    'subOrder',
                    'customer.user',
                    'deliveryAddress',
                ])
                ->orderByRaw("
                    CASE priority
                        WHEN 'urgent' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'normal' THEN 3
                        WHEN 'low' THEN 4
                        ELSE 5
                    END
                ")
                ->orderBy('due_at')
                ->orderBy('created_at')
                ->limit($availableLimit)
                ->get()
                ->filter(fn ($task) => $this->agentCovers($agent, $task))
                ->values();
        }

        return view('agent.tasks.available', compact(
            'tasks',
            'agent',
            'canSelfAssign',
            'agentAtMaxCapacity',
            'agentAtDailyLimit',
            'agentOnline',
            'agentInShift',
            'agentAvailable',
            'maxConcurrentTasks',
            'maxDailySelfAssign',
            'todaySelfAssigns',
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // 3. Show — تفاصيل مهمة
    // ═══════════════════════════════════════════════════════════════

    public function show(DeliveryTask $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'order',
            'subOrder',
            'customer.user',
            'deliveryAddress',
            'pickupWarehouse',
            'attempts',
            'logs',
            'proof',
            'agent.user',
            'rto',
            'commissions',
        ]);

        $settings = [
            'max_attempts'            => (int)   config('delivery.max_attempts', 3),
            'offer_timeout'           => (int)   config('delivery.offer_timeout_seconds', 300),
            'pod_otp_threshold'       => (float) config('delivery.pod_otp_threshold', 1000),
            'pod_id_verify_threshold' => (float) config('delivery.pod_id_verify_threshold', 5000),
            'pod_max_distance'        => (int)   config('delivery.pod_max_distance_meters', 500),
            'default_due_hours'       => (int)   config('delivery.default_due_hours', 24),
            'max_concurrent_tasks'    => (int)   config('delivery.max_concurrent_tasks', 5),
            'rto_compensation'        => (float) config('delivery.rto_compensation', 10),
            'self_assign_bonus'       => (float) config('delivery.self_assign_bonus_per_task', 5),
        ];

        $nearbyTasks = collect();
        if ($task->delivery_lat && $task->delivery_lng && $task->agent_id === auth()->user()->deliveryAgent->id) {
            $nearbyTasks = DeliveryTask::query()
                ->where('agent_id', auth()->user()->deliveryAgent->id)
                ->whereNotIn('status', ['delivered', 'cancelled', 'returned_to_origin'])
                ->where('id', '!=', $task->id)
                ->limit(3)
                ->get();
        }

        return view('agent.tasks.show', compact('task', 'settings', 'nearbyTasks'));
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. Accept / Reject
    // ═══════════════════════════════════════════════════════════════

    /**
     * قبول مهمة معروضة.
     */
    public function accept(AcceptTaskRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('accept', $task);

        try {
            $this->taskService->accept($task, auth()->user()->deliveryAgent->id);

            $message = '✅ تم قبول المهمة بنجاح';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => $task->fresh()->status->value,
                ]);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Task accept failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            $message = 'تعذر قبول المهمة: ' . $e->getMessage();

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }
    }

    /**
     * رفض مهمة معروضة.
     */
    public function reject(RejectTaskRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('reject', $task);

        try {
            $this->taskService->reject(
                $task,
                auth()->user()->deliveryAgent->id,
                $request->reason,
            );

            $rejectionCount = $task->fresh()->rejection_count;

            $message = match (true) {
                $rejectionCount >= 5 => 'تم رفض المهمة — سيتم تصعيدها للإدارة',
                $rejectionCount >= 3 => 'تم رفض المهمة — سيتم مراجعتها',
                default              => 'تم رفض المهمة',
            };

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => $task->fresh()->status->value,
                ]);
            }

            return redirect()
                ->route('agent.tasks.index')
                ->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Task reject failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            $message = 'تعذر رفض المهمة: ' . $e->getMessage();

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 5. Self Assign
    // ═══════════════════════════════════════════════════════════════

    /**
     * إسناد المهمة لنفسي (Self-Assign).
     */
    public function selfAssign(Request $request, DeliveryTask $task): RedirectResponse|JsonResponse
{
    $this->authorize('selfAssign', $task);

    try {
        $agent = auth()->user()->deliveryAgent;
        
        // ✅ تحقق مسبق مع رسالة واضحة
        if (!$this->assignment->agentCoversTask($agent, $task)) {
            $city     = data_get($task->delivery_address_snapshot, 'city', '—');
            $district = data_get($task->delivery_address_snapshot, 'district', '—');
            $agentCity = $agent->address?->city 
                ?? $agent->user?->customer?->addresses()->first()?->city 
                ?? 'غير محدد';

            $message = "لا يمكن إسناد المهمة — موقعك ({$agentCity}) خارج التغطية (المهمة في: {$city} - {$district}).";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $this->assignment->selfAssign($task, $agent);

        $bonus = (float) config('delivery.self_assign_bonus_per_task', 5);
        $message = $bonus > 0
            ? "✅ تم إسناد المهمة لنفسك (+{$bonus} ر.س مكافأة)"
            : '✅ تم إسناد المهمة لنفسك';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status'  => $task->fresh()->status->value,
            ]);
        }

        return redirect()->route('agent.tasks.show', $task)->with('success', $message);

    } catch (\Throwable $e) {
        \Log::error('Self assign failed', ['task_id' => $task->id, 'error' => $e->getMessage()]);
        
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    // ═══════════════════════════════════════════════════════════════
    // 6. Update Status
    // ═══════════════════════════════════════════════════════════════

    /**
     * تحديث حالة المهمة.
     */
    public function updateStatus(UpdateTaskStatusRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        try {
            $newStatus = TaskStatus::from($request->status);

            $this->taskService->updateStatus(
                $task,
                $newStatus,
                auth()->user(),
                $request->note,
            );

            $message = '✅ تم تحديث الحالة إلى: ' . $newStatus->label();

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => $newStatus->value,
                ]);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Task status update failed', [
                'task_id'    => $task->id,
                'new_status' => $request->status,
                'error'      => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 7. Confirm Pickup
    // ═══════════════════════════════════════════════════════════════

    /**
     * تأكيد استلام الشحنة من المستودع.
     */
    public function confirmPickup(Request $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        $request->validate([
            'barcode' => ['nullable', 'string', 'max:100'],
            'notes'   => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->taskService->updateStatus(
                $task,
                TaskStatus::AT_WAREHOUSE,
                auth()->user(),
                'وصول للمستودع',
            );

            $this->taskService->updateStatus(
                $task->fresh(),
                TaskStatus::PICKED_UP,
                auth()->user(),
                $request->notes ?? 'تم الاستلام من المستودع',
            );

            $message = '✅ تم تأكيد استلام الشحنة';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => 'picked_up',
                ]);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Pickup confirm failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 8. Arrive at Customer
    // ═══════════════════════════════════════════════════════════════

    /**
     * تأكيد الوصول للعميل.
     */
    public function arriveAtCustomer(Request $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        try {
            $this->taskService->updateStatus(
                $task,
                TaskStatus::ARRIVED_AT_CUSTOMER,
                auth()->user(),
                'وصل للعميل',
            );

            $message = '✅ تم تأكيد الوصول للعميل';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => 'arrived_at_customer',
                ]);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Arrive failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 9. Record Attempt
    // ═══════════════════════════════════════════════════════════════

    /**
     * تسجيل محاولة توصيل فاشلة.
     */
    public function recordAttempt(RecordAttemptRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        $maxAttempts = (int) config('delivery.max_attempts', 3);

        if ($task->attempt_count >= $maxAttempts) {
            $message = "لا يمكن تسجيل محاولة إضافية — تم تجاوز الحد الأقصى ({$maxAttempts}).";

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        try {
            DeliveryAttempt::create([
                'task_id'           => $task->id,
                'agent_id'          => auth()->user()->deliveryAgent->id,
                'attempt_number'    => $task->attempt_count + 1,
                'result'            => $request->result,
                'notes'             => $request->notes,
                'photo_url'         => $request->hasFile('photo')
                    ? $request->file('photo')->store('delivery_attempts', 'public')
                    : null,
                'lat'               => $request->lat,
                'lng'               => $request->lng,
                'next_attempt_at'   => $request->next_attempt_at,
                'reschedule_reason' => $request->reschedule_reason,
                'attempted_at'      => now(),
                'recorded_by'       => auth()->id(),
            ]);

            $this->taskService->markFailed($task, $request->result, $request->notes);

            $remaining = max(0, $maxAttempts - ($task->attempt_count + 1));

            $message = match (true) {
                $remaining === 0 => '⚠️ تم تسجيل المحاولة الأخيرة — سيبدأ RTO تلقائياً',
                $remaining === 1 => '⚠️ تم تسجيل المحاولة — متبقية محاولة واحدة',
                default          => "تم تسجيل المحاولة — متبقي {$remaining} محاولات",
            };

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => $task->fresh()->status->value,
                ]);
            }

            return back()->with('warning', $message);

        } catch (\Throwable $e) {
            \Log::error('Record attempt failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 10. Postpone
    // ═══════════════════════════════════════════════════════════════

    /**
     * تأجيل المهمة.
     */
    public function postpone(PostponeTaskRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        try {
            $this->taskService->postpone(
                $task,
                $request->new_date,
                $request->reason,
            );

            $message = '⏸️ تم تأجيل المهمة بنجاح';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => $task->fresh()->status->value,
                ]);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            \Log::error('Postpone failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 11. RTO
    // ═══════════════════════════════════════════════════════════════

    /**
     * بدء إرجاع المهمة للمستودع.
     */
    public function initiateRto(InitiateRtoRequest $request, DeliveryTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('updateStatus', $task);

        if ($task->attempt_count === 0) {
            $message = 'يجب تسجيل محاولة توصيل واحدة على الأقل قبل RTO.';

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('warning', $message);
        }

        try {
            $this->rtoService->initiate($task, $request->reason, $request->description);

            $compensation = (float) config('delivery.rto_compensation', 10);

            $message = $compensation > 0
                ? "⚠️ تم بدء RTO — ستحصل على تعويض {$compensation} ر.س"
                : '⚠️ تم بدء RTO';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status'  => 'returned_to_origin',
                ]);
            }

            return redirect()
                ->route('agent.tasks.show', $task)
                ->with('info', $message);

        } catch (\Throwable $e) {
            \Log::error('RTO init failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);

            if ($this->wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // Private Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ التحقق من تغطية المندوب لموقع المهمة.
     *
     * 4 مستويات:
     *  1. الفرع مطابق (تحقق سريع)
     *  2. المخزن ضمن نطاق الفرع (تحقق سريع)
     *  3. Zones جغرافية (تحقق دقيق)
     *  4. Fallback: مطابقة نصية للمدينة/الحي
     */
    protected function agentCovers($agent, DeliveryTask $task): bool
    {
        // ═══ 1. الفرع ═══
        if ((int) $task->branch_id !== (int) $agent->branch_id) {
            return false;
        }

        // ═══ 2. المخزن ═══
        if ($agent->primary_warehouse_id && $task->pickup_warehouse_id) {
            if ((int) $task->pickup_warehouse_id !== (int) $agent->primary_warehouse_id) {
                $isSameBranch = \App\Models\Warehouse::where('id', $task->pickup_warehouse_id)
                    ->where('branch_id', $agent->branch_id)
                    ->exists();

                if (!$isSameBranch) {
                    return false;
                }
            }
        }

        // ═══ 3. Zones جغرافية ═══
        $lat  = (float) $task->delivery_lat;
        $lng  = (float) $task->delivery_lng;
        $city = data_get($task->delivery_address_snapshot, 'city');

        $hasZones = $agent->zones()->where('is_active', true)->exists();

        if ($hasZones && $lat && $lng) {
            $covered = $agent->zones()
                ->where('is_active', true)
                ->get()
                ->contains(fn ($z) => $z->coversLocation($lat, $lng, $city));

            if ($covered) {
                return true;
            }
            // لم تُغطَّ بالـ zones → جرّب المطابقة النصية
        }

        // ═══ 4. Fallback: مطابقة نصية ═══
        return $this->agentCoversByText($agent, $task);
    }

    /**
     * ✅ مطابقة نصية: عنوان المندوب vs عنوان المهمة.
     */
    protected function agentCoversByText($agent, DeliveryTask $task): bool
    {
        $snapshot = $task->delivery_address_snapshot ?? [];

        $taskCity     = data_get($snapshot, 'city');
        $taskDistrict = data_get($snapshot, 'district');

        if (!$taskCity && !$taskDistrict) {
            return false;
        }

        // ═══ مصدر عنوان المندوب ═══
        $agentAddress = $agent->address;

        if (!$agentAddress) {
            \Log::info('agentCoversByText: agent has no address — permissive allow', [
                'agent_id' => $agent->id,
                'task_id'  => $task->id,
            ]);

            return true;
        }

        $agentCity     = $agentAddress->city;
        $agentDistrict = $agentAddress->district;

        // مطابقة الحي (أعلى دقة)
        if ($taskDistrict && $agentDistrict) {
            if ($this->textMatch($taskDistrict, $agentDistrict)) {
                return true;
            }
        }

        // مطابقة المدينة
        if ($taskCity && $agentCity) {
            if ($this->textMatch($taskCity, $agentCity)) {
                return true;
            }
        }

        return false;
    }

    /**
     * ✅ مطابقة نصية ذكية (مع تطبيع عربي).
     */
    protected function textMatch(?string $a, ?string $b): bool
    {
        if (!$a || !$b) return false;

        $normalize = fn(string $s) => trim(
            preg_replace(
                '/[أإآٱ]/u',
                'ا',
                preg_replace(
                    '/[ىئ]/u',
                    'ي',
                    preg_replace('/ة/u', 'ه', mb_strtolower($s, 'UTF-8'))
                )
            )
        );

        $na = $normalize($a);
        $nb = $normalize($b);

        if ($na === '' || $nb === '') return false;

        // مطابقة تامة
        if ($na === $nb) return true;

        // أحدهما يحتوي الآخر (≥3 أحرف)
        if (mb_strlen($na) >= 3 && mb_strlen($nb) >= 3) {
            if (str_contains($na, $nb) || str_contains($nb, $na)) {
                return true;
            }
        }

        return false;
    }

    /**
     * ✅ إحصائيات المندوب السريعة.
     */
    protected function getAgentStats($agent): array
    {
        return [
            'total'        => DeliveryTask::where('agent_id', $agent->id)->count(),
            'active'       => DeliveryTask::where('agent_id', $agent->id)
                ->whereNotIn('status', ['delivered', 'cancelled', 'returned_to_origin'])
                ->count(),
            'today'        => DeliveryTask::where('agent_id', $agent->id)
                ->whereDate('created_at', today())
                ->count(),
            'delivered'    => DeliveryTask::where('agent_id', $agent->id)
                ->where('status', 'delivered')
                ->count(),
            'failed'       => DeliveryTask::where('agent_id', $agent->id)
                ->where('status', 'failed')
                ->count(),
            'rto'          => DeliveryTask::where('agent_id', $agent->id)
                ->where('is_rto', true)
                ->count(),
            'sla_breached' => DeliveryTask::where('agent_id', $agent->id)
                ->where('sla_breached', true)
                ->count(),
        ];
    }
}