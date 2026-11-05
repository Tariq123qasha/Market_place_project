<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Delivery\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\DeliveryTask;
use App\Services\Delivery\DeliveryTaskService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryTaskController extends Controller
{
    public function __construct(protected DeliveryTaskService $service) {}

    public function index(Request $request): View
    {
        $tasks = DeliveryTask::with(['order', 'agent', 'customer.user', 'branch'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->agent_id, fn($q) => $q->where('agent_id', $request->agent_id))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->search, fn($q) => $q->where('task_number', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('admin.delivery.tasks.index', compact('tasks'));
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

    public function cancel(Request $request, DeliveryTask $task): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        try {
            $this->service->cancel($task, $request->reason, auth()->user());
            return back()->with('success', 'تم إلغاء المهمة');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}