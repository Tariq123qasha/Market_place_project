<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BranchManagementController extends Controller
{
    public function __construct(
        protected BranchService $branchService
    ) {}

    /**
     * عرض جميع الفروع
     */
    public function index(Request $request): View
    {
        $branches = Branch::with('user', 'store')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->whereHas('user', fn($uq) => $uq->search($request->search)))
            ->latest()
            ->paginate(20);

        return view('admin.branches.index', compact('branches'));
    }

    /**
     * عرض تفاصيل فرع
     */
    public function show(Branch $branch): View
    {
        $branch->load('user', 'store', 'documents', 'auditLogs.user');
        return view('admin.branches.show', compact('branch'));
    }

    /**
     * الموافقة على فرع
     */
    public function approve(Branch $branch): RedirectResponse
    {
        $this->branchService->approve($branch, auth()->user());
        return redirect()->route('admin.branches.index')
            ->with('success', 'تمت الموافقة على الفرع بنجاح');
    }

    /**
     * رفض فرع
     */
    public function reject(Request $request, Branch $branch): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->branchService->reject($branch, $request->reason);
        return redirect()->route('admin.branches.index')
            ->with('success', 'تم رفض الفرع');
    }

    /**
     * تعليق فرع
     */
    public function suspend(Request $request, Branch $branch): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->branchService->suspend($branch, $request->reason);
        return redirect()->route('admin.branches.index')
            ->with('success', 'تم تعليق الفرع');
    }

    /**
     * حظر فرع
     */
    public function ban(Request $request, Branch $branch): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->branchService->ban($branch, $request->reason);
        return redirect()->route('admin.branches.index')
            ->with('success', 'تم حظر الفرع');
    }

    /**
     * إعادة تنشيط فرع
     */
    public function reactivate(Branch $branch): RedirectResponse
    {
        $this->branchService->reactivate($branch);
        return redirect()->route('admin.branches.index')
            ->with('success', 'تم إعادة تنشيط الفرع');
    }
}