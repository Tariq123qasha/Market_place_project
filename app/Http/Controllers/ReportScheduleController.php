<?php

namespace App\Http\Controllers;

use App\Models\ReportSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportScheduleController extends Controller
{
    /**
     * عرض جميع جداول التقارير.
     */
    public function index(): View
    {
        $schedules = ReportSchedule::with('user')->latest()->paginate(20);
        return view('reports.schedules.index', compact('schedules'));
    }

    /**
     * عرض نموذج إنشاء جدولة.
     */
    public function create(): View
    {
        return view('reports.schedules.create');
    }

    /**
     * حفظ جدولة جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_type' => 'required|string|max:50',
            'report_name' => 'required|string|max:150',
            'frequency' => 'required|in:daily,weekly,monthly,quarterly',
            'scheduled_time' => 'required|date_format:H:i',
            'scheduled_day' => 'nullable|integer|min:1|max:28',
            'output_format' => 'required|in:pdf,excel,csv',
            'email_to' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['next_generation_at'] = $this->calculateNextGeneration($request->frequency, $request->scheduled_time);

        ReportSchedule::create($validated);

        return redirect()->route('reports.schedules.index')
            ->with('success', 'تم إنشاء الجدولة بنجاح');
    }

    /**
     * حذف جدولة.
     */
    public function destroy(ReportSchedule $schedule): RedirectResponse
    {
        $schedule->delete();
        return redirect()->route('reports.schedules.index')
            ->with('success', 'تم حذف الجدولة');
    }

    /**
     * حساب تاريخ التوليد التالي.
     */
    private function calculateNextGeneration(string $frequency, string $time): \Carbon\Carbon
    {
        $now = now();
        $next = $now->copy()->setTimeFromTimeString($time);

        if ($next->isPast()) {
            $next->addDay();
        }

        return match ($frequency) {
            'weekly' => $next->addWeek(),
            'monthly' => $next->addMonth(),
            'quarterly' => $next->addQuarter(),
            default => $next,
        };
    }
}