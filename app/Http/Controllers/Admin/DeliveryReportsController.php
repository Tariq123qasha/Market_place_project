<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAgent;
use App\Models\DeliveryTask;
use App\Services\Delivery\DeliveryPerformanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryReportsController extends Controller
{
    public function __construct(protected DeliveryPerformanceService $service) {}

    public function dashboard(Request $request): View
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $stats = [
            'total_tasks'     => DeliveryTask::whereBetween('created_at', [$from, $to])->count(),
            'delivered'       => DeliveryTask::whereBetween('created_at', [$from, $to])->where('status', 'delivered')->count(),
            'failed'          => DeliveryTask::whereBetween('created_at', [$from, $to])->where('status', 'failed')->count(),
            'rto'             => DeliveryTask::whereBetween('created_at', [$from, $to])->where('is_rto', true)->count(),
            'active_agents'   => DeliveryAgent::where('status', 'active')->count(),
            'avg_duration'    => DeliveryTask::whereBetween('delivered_at', [$from, $to])->avg('total_minutes') ?? 0,
        ];

        $ranking = $this->service->getRanking($from, $to, 10);

        return view('admin.delivery.reports.dashboard', compact('stats', 'ranking', 'from', 'to'));
    }

    public function agents(Request $request): View
    {
        $agents = DeliveryAgent::with('user')
            ->where('status', 'active')
            ->orderByDesc('total_deliveries')
            ->paginate(50);

        return view('admin.delivery.reports.agents', compact('agents'));
    }
}