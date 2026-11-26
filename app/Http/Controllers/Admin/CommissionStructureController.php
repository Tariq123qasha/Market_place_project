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
   
    public function index(Request $request)
    {
        $query = CommissionStructure::with('createdBy');

        // 1. الفلاتر
        if ($request->filled('search')) {
            $query->where('id', $request->search);
        }
        if ($request->filled('scope_type')) {
            $query->where('scope_type', $request->scope_type);
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === '1');
        }

        $structures = (clone $query)->latest()->paginate(20);

        // جلب القائمة للبحث
        $searchableStructures = CommissionStructure::select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($s) => ['id' => (string) $s->id, 'name' => $s->name])
            ->toArray();

        // 2. الإحصائيات
        $stats = [
            'total'    => (clone $query)->count(),
            'active'   => (clone $query)->where('is_active', true)->count(),
            'platform' => (clone $query)->where('scope_type', 'platform')->count(),
            'specific' => (clone $query)->whereIn('scope_type', ['category', 'branch', 'product'])->count(),
        ];

        // 3. المخططات (توزيع الأنواع)
        $typeLabels = [
            'percentage' => 'نسبة مئوية', 'fixed' => 'مبلغ ثابت',
            'mixed' => 'مختلط', 'tiered' => 'متدرج',
        ];
        $typeChartData = (clone $query)->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->get()
            ->map(fn($item) => [
                'name' => $typeLabels[$item->type] ?? $item->type,
                'value' => $item->count
            ])->toArray();

        $chartData = ['type' => $typeChartData];

        // 4. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.commissions.structures._table', compact('structures'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.commissions.structures.index', compact('structures', 'stats', 'chartData', 'searchableStructures'));
    }

    // ... (باقي الدوال store, create, edit, update كما هي) ...

    public function destroy(Request $request, CommissionStructure $structure)
    {
        // منع حذف العمولة الافتراضية إن كانت مرتبطة
        if ($structure->scope_type === 'platform' && $structure->is_active) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'لا يمكن حذف العمولة العامة النشطة'], 422);
            }
            return back()->with('error', 'لا يمكن حذف العمولة العامة النشطة');
        }

        $structure->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم حذف الهيكل بنجاح']);
        }

        return redirect()->route('admin.commissions.structures.index')->with('success', 'تم حذف الهيكل');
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
    public function show(CommissionStructure $structure): View
{
    return view('admin.commissions.structures.show', compact('structure'));
}

}
