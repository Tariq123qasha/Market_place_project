<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class CommissionStructureController extends Controller
{
    /**
     * قواعد التحقق المشتركة بين الإضافة والتعديل.
     */
    protected function validationRules(): array
    {
        return [
            'scope_type' => ['required', 'in:platform,category,branch,product'],
            'scope_id' => [
                'nullable', 
                'integer', 
                Rule::requiredIf(fn() => in_array(request('scope_type'), ['category', 'branch', 'product']))
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:percentage,fixed,mixed,tiered'],
            'percentage_rate' => [
                'nullable', 
                'numeric', 
                'min:0', 
                'max:100',
                Rule::requiredIf(fn() => in_array(request('type'), ['percentage', 'mixed']))
            ],
            'fixed_amount' => [
                'nullable', 
                'numeric', 
                'min:0',
                Rule::requiredIf(fn() => in_array(request('type'), ['fixed', 'mixed']))
            ],
            'tiers' => [
                Rule::requiredIf(fn() => request('type') === 'tiered'),
                'nullable', 
                'array'
            ],
            'tiers.*.min_amount' => [
                Rule::requiredIf(fn() => request('type') === 'tiered'),
                'nullable', 'numeric', 'min:0'
            ],
            'tiers.*.max_amount' => [
                'nullable', 'numeric', 'gt:tiers.*.min_amount'
            ],
            'tiers.*.rate' => [
                Rule::requiredIf(fn() => request('type') === 'tiered'),
                'nullable', 'numeric', 'min:0', 'max:100'
            ],
            'priority' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'apply_to_shipping' => ['nullable', 'boolean'],
        ];
    }

    /**
     * رسائل الخطأ باللغة العربية.
     */
    protected function validationMessages(): array
    {
        return [
            'name.required' => 'اسم الهيكل مطلوب.',
            'scope_type.required' => 'يجب تحديد النطاق.',
            'scope_id.required' => 'يجب تحديد معرف النطاق عند اختيار تصنيف أو فرع أو منتج.',
            'type.required' => 'يجب تحديد نوع العمولة.',
            'percentage_rate.required' => 'النسبة المئوية مطلوبة لهذا النوع.',
            'percentage_rate.max' => 'النسبة المئوية لا يمكن أن تتجاوز 100.',
            'fixed_amount.required' => 'المبلغ الثابت مطلوب لهذا النوع.',
            'tiers.required' => 'يجب إضافة شريحة واحدة على الأقل للعمولة المتدرجة.',
            'tiers.*.min_amount.required' => 'قيمة "من" مطلوبة في الشرائح.',
            'tiers.*.max_amount.gt' => 'قيمة "إلى" يجب أن تكون أكبر من قيمة "من".',
            'tiers.*.rate.required' => 'نسبة الشريحة مطلوبة.',
            'expires_at.after_or_equal' => 'تاريخ الانتهاء يجب أن يكون بعد أو يساوي تاريخ البدء.',
        ];
    }

    /**
     * عرض جميع هياكل العمولات.
     */
    public function index(Request $request): View
    {
        $structures = CommissionStructure::with('createdBy')
            ->when($request->scope_type, fn($q) => $q->where('scope_type', $request->scope_type))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->latest()
            ->paginate(20);

        return view('admin.commissions.structures.index', compact('structures'));
    }

    /**
     * عرض نموذج إنشاء هيكل عمولة.
     */
    public function create(): View
    {
        $branches = \App\Models\Branch::with('user')->get();
        $categories = \App\Models\Category::where('is_active', true)->get();
        $products = \App\Models\Product::where('status', 'active')->get();

        return view('admin.commissions.structures.create', compact('branches', 'categories', 'products'));
    }

    /**
     * حفظ هيكل عمولة جديد.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        // 1. إصلاح مشكلة NOT NULL للحقول الاختيارية
        $validated['priority'] = $validated['priority'] ?? 0; 
        $validated['description'] = $validated['description'] ?? '';

        // 2. تنظيف البيانات بناءً على النوع
        if ($request->type === 'tiered') {
            $validated['percentage_rate'] = 0; // بدلاً من null لتجنب خطأ القاعدة
            $validated['fixed_amount'] = 0;
        } else {
            $validated['tiers'] = null;
        }

        // 3. تنظيف النطاق
        if ($request->scope_type === 'platform') {
            $validated['scope_id'] = null; // قد تحتاج لجعلها 0 إذا ظهر خطأ مشابه
        }

        $validated['created_by'] = auth()->id();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['apply_to_shipping'] = $request->boolean('apply_to_shipping');

        CommissionStructure::create($validated);

        return redirect()->route('admin.commissions.structures.index')
            ->with('success', 'تم إنشاء هيكل العمولة بنجاح');
    }

    /**
     * عرض نموذج تعديل هيكل عمولة.
     */
    public function edit(CommissionStructure $structure): View
    {
        $branches = \App\Models\Branch::with('user')->get();
        $categories = \App\Models\Category::where('is_active', true)->get();
        $products = \App\Models\Product::where('status', 'active')->get();

        return view('admin.commissions.structures.edit', compact('structure', 'branches', 'categories', 'products'));
    }

    /**
     * تحديث هيكل عمولة.
     */
    public function update(Request $request, CommissionStructure $structure): RedirectResponse
    {
        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        // 1. إصلاح مشكلة NOT NULL للحقول الاختيارية
        $validated['priority'] = $validated['priority'] ?? 0;
        $validated['description'] = $validated['description'] ?? '';

        // 2. تنظيف البيانات بناءً على النوع
        if ($request->type === 'tiered') {
            $validated['percentage_rate'] = 0; // بدلاً من null
            $validated['fixed_amount'] = 0;
        } else {
            $validated['tiers'] = null;
        }

        // 3. تنظيف النطاق
        if ($request->scope_type === 'platform') {
            $validated['scope_id'] = null;
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['apply_to_shipping'] = $request->boolean('apply_to_shipping');

        $structure->update($validated);

        return redirect()->route('admin.commissions.structures.index')
            ->with('success', 'تم تحديث هيكل العمولة بنجاح');
    }

    /**
     * حذف هيكل عمولة.
     */
    public function destroy(CommissionStructure $structure): RedirectResponse
    {
        // منع حذف العمولة الافتراضية إن كانت مرتبطة
        if ($structure->scope_type === 'platform' && $structure->is_active) {
            return back()->with('error', 'لا يمكن حذف العمولة العامة النشطة');
        }

        $structure->delete();

        return redirect()->route('admin.commissions.structures.index')
            ->with('success', 'تم حذف الهيكل');
    }
}