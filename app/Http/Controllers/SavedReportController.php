<?php

namespace App\Http\Controllers;

use App\Models\SavedReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SavedReportController extends Controller
{
    /**
     * عرض التقارير المحفوظة.
     */
    public function index(): View
    {
        $reports = SavedReport::where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('reports.saved.index', compact('reports'));
    }

    /**
     * تنزيل تقرير محفوظ.
     */
    public function download(SavedReport $savedReport): Response|RedirectResponse
    {
        if ($savedReport->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        if (!$savedReport->file_url) {
            return back()->with('error', 'الملف غير متوفر');
        }

        return redirect($savedReport->file_url);
    }
}