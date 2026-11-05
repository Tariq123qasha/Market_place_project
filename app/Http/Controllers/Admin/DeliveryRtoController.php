<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\Admin\ReviewRtoRequest;
use App\Models\DeliveryRto;
use App\Services\Delivery\DeliveryRtoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryRtoController extends Controller
{
    public function __construct(protected DeliveryRtoService $service) {}

    public function index(Request $request): View
    {
        $rtos = DeliveryRto::with(['task', 'agent', 'warehouse'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('admin.delivery.rto.index', compact('rtos'));
    }

    public function show(DeliveryRto $rto): View
    {
        $rto->load(['task.order', 'task.customer.user', 'agent.user', 'warehouse']);
        return view('admin.delivery.rto.show', compact('rto'));
    }

    public function receive(Request $request, DeliveryRto $rto): RedirectResponse
    {
        $this->service->receive($rto, auth()->user());
        return back()->with('success', 'تم تأكيد الاستلام');
    }

    public function review(ReviewRtoRequest $request, DeliveryRto $rto): RedirectResponse
    {
        try {
            if ($request->inspection_result) {
                $this->service->inspect($rto, $request->inspection_result, [], $request->notes);
            }

            if ($request->action === 'approve_refund') {
                $this->service->close($rto);
                return back()->with('success', 'تم إتمام الاسترداد');
            }

            if ($request->action === 'reject_refund') {
                return back()->with('warning', 'تم رفض الاسترداد');
            }

            return back()->with('success', 'تم تحديث RTO');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}