<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\Agent\ReportIncidentRequest;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(): View
    {
        $agent = auth()->user()->deliveryAgent;

        $incidents = SupportTicket::where('user_id', auth()->id())
            ->where('type', 'delivery_incident')
            ->latest()
            ->paginate(20);

        return view('agent.incidents.index', compact('incidents', 'agent'));
    }

    public function store(ReportIncidentRequest $request): RedirectResponse
    {
        $agent = auth()->user()->deliveryAgent;

        SupportTicket::create([
            'ticket_number'      => 'TKT-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4)),
            'user_id'            => auth()->id(),
            'user_type'          => 'delivery_agent',
            'type'               => 'delivery_incident',
            'department'         => 'logistics',
            'priority'           => $request->severity === 'critical' ? 'urgent' : 'high',
            'subject'            => "بلاغ: {$request->incident_type}",
            'description'        => $request->description,
            'status'             => 'open',
            'delivery_task_id'   => $request->task_id,
            'delivery_agent_id'  => $agent->id,
            'metadata'           => [
                'incident_type' => $request->incident_type,
                'severity'      => $request->severity,
                'evidence'      => $request->evidence,
                'location'      => $request->lat ? ['lat' => $request->lat, 'lng' => $request->lng] : null,
            ],
        ]);

        return redirect()->route('agent.incidents.index')
            ->with('success', 'تم إرسال البلاغ. ستتم المتابعة قريباً.');
    }
}