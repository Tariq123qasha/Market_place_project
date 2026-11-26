<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Delivery\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\DeliveryTask;
use App\Models\DeliveryAgent;
use App\Services\Delivery\DeliveryTaskService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class DeliveryTaskController extends Controller
{
    public function __construct(protected DeliveryTaskService $service) {}

    public function index(Request $request)
    {
        // 1. بناء الاستعلام الأساسي
        $query = DeliveryTask::with(['order', 'agent.user', 'customer.user', 'branch'])
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('agent_id'), fn($q) => $q->where('agent_id', $request->agent_id))
            ->when($request->filled('priority'), fn($q) => $q->where('priority', $request->priority))
            ->when($request->filled('search'), function($q) use ($request) {
                $search = trim($request->search);
                $q->where(function($sq) use ($search) {
                    $sq->where('task_number', 'like', "%{$search}%")
                       ->orWhereHas('customer.user', fn($u) => $u->where('first_name', 'like', "%{$search}%")
                           ->orWhere('last_name', 'like', "%{$search}%"));
                });
            });

        // 2. جلب البيانات
        $tasks = (clone $query)->latest()->paginate(20)->withQueryString();

        // 3. الإحصائيات
        $statsRow = (clone $query)->reorder()->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled
        ", [
            TaskStatus::PENDING_ASSIGNMENT->value,
            TaskStatus::ACCEPTED->value,
            TaskStatus::PICKED_UP->value,
            TaskStatus::HEADING_TO_CUSTOMER->value,
            TaskStatus::DELIVERED->value,
            TaskStatus::CANCELLED->value,
        ])->first();

        $stats = [
            'total'       => (int) ($statsRow->total ?? 0),
            'pending'     => (int) ($statsRow->pending ?? 0),
            'in_progress' => (int) ($statsRow->in_progress ?? 0),
            'completed'   => (int) ($statsRow->completed ?? 0),
            'cancelled'   => (int) ($statsRow->cancelled ?? 0),
        ];

        // 4. المخططات (توزيع الحالات)
        $statusLabels = collect(TaskStatus::cases())->mapWithKeys(fn($s) => [$s->value => $s->label()])->toArray();
        $statusChartData = (clone $query)->reorder()->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->get()
            ->map(fn($item) => [
                'name'  => $statusLabels[$item->status?->value] ?? $item->status,
                'value' => $item->count
            ])->toArray();

        $chartData = ['status' => $statusChartData];

        // 5. قائمة المندوبين للبحث الذكي
        $searchableAgents = DeliveryAgent::with('user')
            ->get()
            ->map(fn($a) => ['id' => (string) $a->id, 'name' => $a->full_name ?? 'مندوب #'.$a->id])
            ->toArray();

        // 6. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.delivery.tasks._table', compact('tasks'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.delivery.tasks.index', compact('tasks', 'stats', 'chartData', 'searchableAgents'));
    }
  public function show(DeliveryTask $task): View
    {
        $task->load([
            'order', 'subOrder', 'agent.user', 'customer.user',
            'deliveryAddress', 'pickupWarehouse', 'branch',
            'attempts', 'logs', 'proof', 'rto', 'commissions',
        ]);

        return view('admin.delivery.tasks.show', compact('task'));
    }
    // ... دالة show كما هي ...

    public function cancel(Request $request, DeliveryTask $task)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        try {
            $this->service->cancel($task, $request->reason, auth()->user());
            
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'تم إلغاء المهمة بنجاح']);
            }
            return back()->with('success', 'تم إلغاء المهمة');

        } catch (\Throwable $e) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }
}