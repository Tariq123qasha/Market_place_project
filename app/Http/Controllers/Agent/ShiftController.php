<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAgentShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $agent = auth()->user()->deliveryAgent;

        $currentShift = $agent->currentShift;

        $upcomingShifts = $agent->shifts()
            ->where('shift_date', '>=', today())
            ->orderBy('shift_date')
            ->limit(10)
            ->get();

        $history = $agent->shifts()
            ->where('shift_date', '<', today())
            ->orderByDesc('shift_date')
            ->limit(20)
            ->get();

        // ✅ القيم من الإعدادات
        $defaultShiftHours  = (int) config('agent.default_shift_hours', 8);
        $maxShiftHours      = (int) config('agent.max_shift_hours', 12);
        $breakMinutes       = (int) config('agent.break_minutes_per_shift', 60);
        $allowShiftSwap     = (bool) config('agent.allow_shift_swap', true);

        return view('agent.shifts.index', compact(
            'agent',
            'currentShift',
            'upcomingShifts',
            'history',
            'defaultShiftHours',
            'maxShiftHours',
            'breakMinutes',
            'allowShiftSwap'
        ));
    }

    public function checkIn(Request $request): RedirectResponse
{
    $request->validate([
        'lat' => ['required', 'numeric', 'between:-90,90'],
        'lng' => ['required', 'numeric', 'between:-180,180'],
    ]);

    $agent = auth()->user()->deliveryAgent;

    // ═══ Guard 1: agent exists ═══
    if (!$agent) {
        return back()->with('error', 'حساب المندوب غير مُهيَّأ.');
    }

    // ═══ Guard 2: not already in shift ═══
    if ($agent->in_shift) {
        return back()->with('warning', 'أنت مسجل بالفعل في وردية.');
    }

    // ═══ Guard 3: no active shift in DB ═══
    $existingActive = DeliveryAgentShift::where('agent_id', $agent->id)
        ->where('status', 'active')
        ->whereNull('check_out_at')
        ->exists();

    if ($existingActive) {
        return back()->with('error', 'يوجد وردية نشطة معلّقة — تواصل مع الإدارة.');
    }

    // ═══ ابحث عن وردية مُجدولة اليوم ═══
    $shift = $agent->shifts()
        ->whereDate('shift_date', today())
        ->whereIn('status', ['scheduled'])
        ->first();

    // ═══ إن لم تُوجد، أنشئ WALK-IN ═══
    if (!$shift) {
        $defaultHours = (int) config('agent.default_shift_hours', 8);

        $shift = DeliveryAgentShift::create([
            'agent_id'      => $agent->id,
            'shift_code'    => 'WALKIN-' . $agent->id . '-' . now()->format('YmdHis'),
            'shift_date'    => today(),
            'planned_start' => now()->format('H:i:s'),
            'planned_end'   => now()->addHours($defaultHours)->format('H:i:s'),
            'status'        => 'scheduled',
        ]);
    }

    // ═══ تسجيل الدخول ═══
    try {
        $shift->checkIn($request->lat, $request->lng);

        // ✅ رسالة نجاح مع Late Minutes إن وُجدت
        $lateMsg = $shift->fresh()->late_minutes > 0
            ? " (تأخير: {$shift->fresh()->late_minutes} دقيقة)"
            : '';

        return back()->with('success', 'تم بدء الوردية ✅' . $lateMsg);

    } catch (\Throwable $e) {
        \Log::error('Shift check-in failed', [
            'agent_id' => $agent->id,
            'shift_id' => $shift->id,
            'error'    => $e->getMessage(),
        ]);

        return back()->with('error', $e->getMessage());
    }
}

    public function checkOut(Request $request): RedirectResponse
{
    $request->validate([
        'lat' => ['required', 'numeric', 'between:-90,90'],
        'lng' => ['required', 'numeric', 'between:-180,180'],
    ]);

    $agent = auth()->user()->deliveryAgent;
    $shift = $agent?->currentShift;

    // ═══ Guard 1: shift exists ═══
    if (!$shift) {
        return back()->with('error', 'لا توجد وردية نشطة.');
    }

    // ═══ Guard 2: check_in_at exists ═══
    if (!$shift->check_in_at) {
        return back()->with('error', 'الوردية لم تُسجَّل دخولاً — تواصل مع الإدارة.');
    }

    // ═══ Guard 3: no active tasks ═══
    $activeTasks = $agent->activeTasks()->count();
    if ($activeTasks > 0) {
        return back()->with('warning',
            "لديك {$activeTasks} مهام نشطة. أنهها أولاً."
        );
    }

    // ═══ Guard 4: not on break ═══
    if ($shift->break_started_at) {
        return back()->with('error', 'أنهِ الاستراحة أولاً قبل الخروج.');
    }

    // ═══ تحذير max_shift_hours ═══
    $maxShiftHours = (int) config('agent.max_shift_hours', 12);
    $workedHours   = $shift->check_in_at->diffInHours(now());

    if ($workedHours > $maxShiftHours) {
        \Log::warning('Agent exceeded max shift hours', [
            'agent_id'     => $agent->id,
            'shift_id'     => $shift->id,
            'worked_hours' => $workedHours,
            'max_allowed'  => $maxShiftHours,
        ]);
    }

    // ═══ تسجيل الخروج ═══
    try {
        $shift->checkOut($request->lat, $request->lng);

        $fresh = $shift->fresh();

        $msg = "✅ تم إنهاء الوردية. عملت {$fresh->worked_hours} ساعة";

        if ($fresh->overtime_minutes > 0) {
            $otH = floor($fresh->overtime_minutes / 60);
            $otM = $fresh->overtime_minutes % 60;
            $msg .= " (وقت إضافي: {$otH}س {$otM}د)";
        }

        return back()->with('success', $msg);

    } catch (\Throwable $e) {
        \Log::error('Shift check-out failed', [
            'agent_id' => $agent->id,
            'shift_id' => $shift->id,
            'error'    => $e->getMessage(),
        ]);

        return back()->with('error', $e->getMessage());
    }
}

   public function toggleBreak(): RedirectResponse
{
    $agent = auth()->user()->deliveryAgent;
    $shift = $agent?->currentShift;

    if (!$shift) {
        return back()->with('error', 'لا توجد وردية نشطة.');
    }

    if (!$shift->isActive()) {
        return back()->with('error', 'الوردية ليست نشطة.');
    }

    try {
        if ($shift->isOnBreak()) {
            // ═══ إنهاء الاستراحة ═══
            $shift->endBreak();

            $fresh = $shift->fresh();
            $total = $fresh->break_minutes;

            return back()->with('success',
                "تم إنهاء الاستراحة. الإجمالي: {$total} دقيقة."
            );
        } else {
            // ═══ بدء الاستراحة ═══
            $shift->startBreak();

            return back()->with('success', '☕ بدأت الاستراحة.');
        }

    } catch (\Throwable $e) {
        return back()->with('error', $e->getMessage());
    }
}
}