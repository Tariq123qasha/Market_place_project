<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    /**
     * عرض جميع خطط الاشتراك.
     */
    public function index(): View
    {
        $plans = SubscriptionPlan::orderBy('position')->paginate(20);
        return view('admin.subscriptions.plans.index', compact('plans'));
    }

    /**
     * عرض نموذج إنشاء خطة.
     */
    public function create(): View
    {
        return view('admin.subscriptions.plans.create');
    }

    /**
     * حفظ خطة جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'trial_days' => 'nullable|integer|min:0',
            'max_products' => 'nullable|integer|min:1',
            'commission_discount' => 'nullable|numeric|min:0|max:100',
            'features' => 'nullable|array',
            'is_active' => 'boolean',
            'position' => 'nullable|integer|min:0',
        ]);

        $validated['features'] = $validated['features'] ?? null;
        $validated['is_active'] = $request->boolean('is_active', true);

        SubscriptionPlan::create($validated);

        return redirect()->route('admin.subscriptions.plans.index')
            ->with('success', 'تم إنشاء خطة الاشتراك');
    }

    /**
     * عرض نموذج تعديل خطة.
     */
    public function edit(SubscriptionPlan $plan): View
    {
        return view('admin.subscriptions.plans.edit', compact('plan'));
    }

    /**
     * تحديث خطة.
     */
    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'trial_days' => 'nullable|integer|min:0',
            'max_products' => 'nullable|integer|min:1',
            'commission_discount' => 'nullable|numeric|min:0|max:100',
            'features' => 'nullable|array',
            'is_active' => 'boolean',
            'position' => 'nullable|integer|min:0',
        ]);

        $validated['features'] = $validated['features'] ?? null;
        $validated['is_active'] = $request->boolean('is_active', true);

        $plan->update($validated);

        return back()->with('success', 'تم تحديث الخطة');
    }

    /**
     * حذف خطة.
     */
    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        if ($plan->branchSubscriptions()->where('status', 'active')->exists()) {
            return back()->with('error', 'لا يمكن حذف خطة مرتبطة باشتراكات نشطة');
        }

        $plan->delete();

        return redirect()->route('admin.subscriptions.plans.index')
            ->with('success', 'تم حذف الخطة');
    }
}