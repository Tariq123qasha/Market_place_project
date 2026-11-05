<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        return view('agent.support.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        \App\Models\SupportTicket::create([
            'ticket_number' => 'TKT-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4)),
            'user_id'       => auth()->id(),
            'user_type'     => 'delivery_agent',
            'type'          => 'inquiry',
            'department'    => 'logistics',
            'priority'      => 'medium',
            'subject'       => $data['subject'],
            'description'   => $data['message'],
            'status'        => 'open',
        ]);

        return redirect()->route('tickets.index')
            ->with('success', 'تم فتح تذكرة دعم');
    }
}