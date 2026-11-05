<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Services\Delivery\DeliveryPerformanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function __construct(protected DeliveryPerformanceService $service) {}

    public function index(Request $request): View
    {
        $agent = auth()->user()->deliveryAgent;

        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $stats = $this->service->calculateStats($agent, $from, $to);
        $ranking = $this->service->getRanking($from, $to, 10);

        return view('agent.performance.index', compact('agent', 'stats', 'ranking', 'from', 'to'));
    }
}