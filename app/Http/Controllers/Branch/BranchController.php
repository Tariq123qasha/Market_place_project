<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BranchController extends Controller
{
    public function __construct(
        protected BranchService $branchService
    ) {}

    /**
     * لوحة تحكم الفرع
     */
    public function dashboard(): View|RedirectResponse
    {
        $branch = auth()->user()->branch;

        // إذا لم يكن لديه سجل فرع (نادراً)، أو لم يكمل إعداد المتجر
        if (!$branch || !$branch->store) {
            return redirect()->route('branch.onboarding')
                ->with('info', 'الرجاء إكمال بيانات متجرك أولاً');
        }

        if (!$branch->isActive()) {
            return view('branch.pending');
        }

        return view('branch.dashboard', compact('branch'));
    }

    /**
     * إعدادات المتجر
     */
    public function settings(): View|RedirectResponse
    {
        $branch = auth()->user()->branch;

        // إذا لم يكمل إعداد المتجر بعد
        if (!$branch || !$branch->store) {
            return redirect()->route('branch.onboarding')
                ->with('info', 'يجب إنشاء متجرك أولاً قبل الوصول إلى الإعدادات');
        }

        $store = $branch->store;
        return view('branch.settings', compact('branch', 'store'));
    }

    /**
     * تحديث إعدادات المتجر
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $branch = auth()->user()->branch;

        if (!$branch || !$branch->store) {
            return redirect()->route('branch.onboarding')
                ->with('error', 'لم يتم إعداد متجرك بعد');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:stores,name,' . $branch->store->id],
            'description' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->branchService->updateStore($branch, $request->all());
            return redirect()->route('branch.settings')
                ->with('success', 'تم تحديث إعدادات المتجر بنجاح');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * صفحة الفرع المعلق
     */
    public function pending(): View
    {
        return view('branch.pending');
    }
}