<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Branch;
use App\Services\BulkCouponGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
class PromotionController extends Controller
{
    /**
     * ✅ الأنواع المتاحة للمشرف (كل الأنواع)
     */
    protected const ADMIN_PROMOTION_TYPES = [
        'percentage_discount',
        'fixed_discount',
        'buy_x_get_y',
        'free_shipping',
        'bundle_discount',
        'tiered_discount',
        'second_item_discount',
        'volume_discount',
        'cross_sell_discount',
        'cheapest_free',
    ];

    /**
     * ✅ أنواع النطاق المتاحة للمشرف (كل الأنواع)
     */
    protected const ADMIN_SCOPE_TYPES = [
        'platform',
        'branch',
        'category',
        'brand',
        'products',
        'rules',
    ];
public function index(Request $request)
{
    // 1. بناء الاستعلام (Eager Loading — منع N+1)
    $query = Promotion::with(['branch.store', 'branch.user', 'createdBy'])
        ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
        ->when($request->filled('scope_type'), fn($q) => $q->where('scope_type', $request->scope_type))
        ->when($request->filled('branch_id'), function ($q) use ($request) {
            if ($request->branch_id === 'platform') {
                $q->whereNull('branch_id');
            } else {
                $q->where('branch_id', $request->branch_id);
            }
        })
        ->when($request->filled('is_active'), fn($q) => $q->where('is_active', $request->is_active === '1'))
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->search);
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        });

    $promotions = (clone $query)->orderByDesc('priority')->latest()->paginate(20)->withQueryString();

    // 2. الإحصائيات (استعلام واحد)
    $statsRow = (clone $query)->reorder()->selectRaw("
        COUNT(*) as total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN is_auto_apply = 1 THEN 1 ELSE 0 END) as auto_apply,
        SUM(CASE WHEN exclusive = 1 THEN 1 ELSE 0 END) as exclusive,
        SUM(CASE WHEN branch_id IS NULL THEN 1 ELSE 0 END) as platform,
        SUM(CASE WHEN branch_id IS NOT NULL THEN 1 ELSE 0 END) as branch
    ")->first();

    $stats = [
        'total'      => (int) ($statsRow->total ?? 0),
        'active'     => (int) ($statsRow->active ?? 0),
        'auto_apply' => (int) ($statsRow->auto_apply ?? 0),
        'exclusive'  => (int) ($statsRow->exclusive ?? 0),
        'platform'   => (int) ($statsRow->platform ?? 0),
        'branch'     => (int) ($statsRow->branch ?? 0),
    ];

    // 3. المخططات
    $typeLabels = [
        'percentage_discount'  => 'خصم نسبي',
        'fixed_discount'       => 'خصم ثابت',
        'buy_x_get_y'          => 'اشترِ X احصل Y',
        'free_shipping'        => 'شحن مجاني',
        'bundle_discount'      => 'خصم حزمة',
        'tiered_discount'      => 'خصم متدرج',
        'second_item_discount' => 'القطعة الثانية',
        'volume_discount'      => 'خصم الكمية',
        'cross_sell_discount'  => 'بيع متقاطع',
        'cheapest_free'        => 'أرخص مجاناً',
    ];
    $typeColors = [
        'percentage_discount'  => '#10b981', 'fixed_discount'       => '#3b82f6',
        'buy_x_get_y'          => '#a855f7', 'free_shipping'        => '#06b6d4',
        'bundle_discount'      => '#6366f1', 'tiered_discount'      => '#f59e0b',
        'second_item_discount' => '#ec4899', 'volume_discount'      => '#14b8a6',
        'cross_sell_discount'  => '#f97316', 'cheapest_free'        => '#f43f5e',
    ];

    $typeDistribution = (clone $query)->reorder()
        ->selectRaw('type, count(*) as count')
        ->groupBy('type')
        ->get()
        ->map(fn($item) => [
            'name'      => $typeLabels[$item->type] ?? $item->type,
            'value'     => (int) $item->count,
            'itemStyle' => ['color' => $typeColors[$item->type] ?? '#64748b'],
        ])->toArray();

    $scopeDistribution = [
        ['name' => 'المنصة', 'value' => $stats['platform'], 'itemStyle' => ['color' => '#8b5cf6']],
        ['name' => 'الفروع', 'value' => $stats['branch'],   'itemStyle' => ['color' => '#6366f1']],
    ];

    $chartData = ['type' => $typeDistribution, 'scope' => $scopeDistribution];

    // 4. جلب الفروع للبحث الذكي
    $searchableBranches = Branch::with('store')
        ->where('status', 'active')
        ->orderBy('id')
        ->get()
        ->map(fn($b) => ['id' => (string) $b->id, 'name' => $b->store?->name ?? 'فرع #'.$b->id])
        ->toArray();

    // 5. خيارات فلتر الفرع/المنصة
    $branchOptions = array_merge(
        [['id' => 'platform', 'name' => '🌐 عروض المنصة فقط']],
        $searchableBranches
    );

    // 6. استجابة AJAX
    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'      => view('admin.promotions._table', compact('promotions'))->render(),
            'stats'     => $stats,
            'chartData' => $chartData,
        ]);
    }

    return view('admin.promotions.index', compact('promotions', 'stats', 'chartData', 'branchOptions'));
}

// ═══════════════════════════════════════════════════════════
// دالة التفعيل مع دعم AJAX
// ═══════════════════════════════════════════════════════════
public function toggle(Request $request, Promotion $promotion)
{
    try {
        $newState = !$promotion->is_active;

        $promotion->update([
            'is_active'            => $newState,
            'is_manually_disabled' => !$newState,
        ]);

        Cache::forget('active_promotion_ids');

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $newState ? 'تم تفعيل العرض' : 'تم تعطيل العرض',
            ]);
        }

        return back()->with('success', 'تم تغيير حالة العرض');

    } catch (\Throwable $e) {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'فشل تغيير الحالة'], 500);
        }
        return back()->with('error', 'فشل تغيير الحالة');
    }
}

// ═══════════════════════════════════════════════════════════
// دالة الحذف مع دعم AJAX
// ═══════════════════════════════════════════════════════════
public function destroy(Request $request, Promotion $promotion)
{
    try {
        if ($promotion->usage()->exists()) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'لا يمكن حذف عرض تم استخدامه'], 422);
            }
            return back()->with('error', 'لا يمكن حذف عرض تم استخدامه');
        }

        $promotion->delete();
        Cache::forget('active_promotion_ids');

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم حذف العرض']);
        }

        return redirect()->route('admin.promotions.index')->with('success', 'تم حذف العرض');

    } catch (\Throwable $e) {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'فشل الحذف'], 500);
        }
        return back()->with('error', 'فشل الحذف');
    }
}

    // ═══════════════════════════════════════════════════════════
    // 2) CREATE
    // ═══════════════════════════════════════════════════════════
    public function create(): View
    {
        return view('admin.promotions.create', [
            'branches'    => Branch::with('user', 'store')
                ->where('status', 'active')
                ->orderBy('id')
                ->get(),

            'products'   => Product::where('status', 'active')
                ->select('id', 'name', 'branch_id', 'price')
                ->orderBy('name')
                ->limit(2000)
                ->get(),

            'categories' => Category::where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name')
                ->get(),

            'brands'     => Brand::where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name')
                ->get(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    // 3) STORE
    // ═══════════════════════════════════════════════════════════
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());

        try {
            DB::transaction(function () use ($validated, $request) {

                // ═══════════════════════════════════════════════════════
                // ✅ 1) نوع الخصم
                // ═══════════════════════════════════════════════════════
                $validated['discount_type'] = $this->resolveDiscountType(
                    $validated['type'],
                    $request->input('discount_type')
                );

                // ═══════════════════════════════════════════════════════
                // ✅ 2) قيمة الخصم
                // ═══════════════════════════════════════════════════════
                $validated['discount_value'] = $this->resolveDiscountValue(
                    $validated['type'],
                    $request,
                    $validated
                );

                // ═══════════════════════════════════════════════════════
                // ✅ 3) Settings
                // ═══════════════════════════════════════════════════════
                $settings = $this->buildSettings($request, $validated['type']);
                if (!empty($settings)) {
                    $validated['settings'] = $settings;
                }

                // ═══════════════════════════════════════════════════════
                // ✅ 4) Scope
                // ═══════════════════════════════════════════════════════
                $scopeData = $this->resolveScope($request, $validated['branch_id'] ?? null);
                $validated['scope_type'] = $scopeData['scope_type'];
                $validated['scope_ids']  = $scopeData['scope_ids'];

                // ═══════════════════════════════════════════════════════
                // ✅ 5) المنشئ
                // ═══════════════════════════════════════════════════════
                $validated['created_by'] = auth()->id();

                // ═══════════════════════════════════════════════════════
                // ✅ 6) Boolean casting
                // ═══════════════════════════════════════════════════════
                $validated['is_active']       = $request->boolean('is_active', true);
                $validated['is_auto_apply']   = $request->boolean('is_auto_apply', false);
                $validated['stackable']       = $request->boolean('stackable', false);
                $validated['exclusive']       = $request->boolean('exclusive', false);
// إذا فعّل المشرف العرض يدوياً من الفورم → ارفع القفل
if ($request->boolean('is_active')) {
    $validated['is_manually_disabled'] = false;
}
// إذا عطّله → ضع القفل
else {
    $validated['is_manually_disabled'] = true;
}
                unset($validated['tiers']);

                // ✅ تحقق أخير
                if (!$validated['is_auto_apply'] && empty($validated['code'])) {
                    throw new \Exception('يجب إما تفعيل التطبيق التلقائي أو تحديد كود للكوبون');
                }

                Promotion::create($validated);
            });
\Illuminate\Support\Facades\Cache::forget('active_promotion_ids');
            return redirect()
                ->route('admin.promotions.index')
                ->with('success', 'تم إنشاء العرض بنجاح');

        } catch (\Throwable $e) {
            Log::error('فشل إنشاء العرض', [
                'error' => $e->getMessage(),
                'input' => $request->except(['_token']),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 4) EDIT
    // ═══════════════════════════════════════════════════════════
    public function edit(Promotion $promotion): View
    {
        $promotion->load(['rules', 'branch.store', 'branch.user']);

        return view('admin.promotions.edit', [
            'promotion'  => $promotion,

            'branches'    => Branch::with('user', 'store')
                ->where('status', 'active')
                ->orderBy('id')
                ->get(),

            'products'   => Product::where('status', 'active')
                ->select('id', 'name', 'branch_id', 'price')
                ->orderBy('name')
                ->limit(2000)
                ->get(),

            'categories' => Category::where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name')
                ->get(),

            'brands'     => Brand::where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name')
                ->get(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    // 5) UPDATE
    // ═══════════════════════════════════════════════════════════
    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        // ⚠️ منع تغيير النوع بعد الاستخدام
        if ($promotion->used_count > 0
            && $request->filled('type')
            && $request->type !== $promotion->type) {
            return back()->with('error', 'لا يمكن تغيير نوع العرض بعد استخدامه');
        }

        $validated = $request->validate(
            $this->rules($promotion->id),
            $this->messages()
        );

        try {
            DB::transaction(function () use ($validated, $request, $promotion) {

                $validated['discount_type'] = $this->resolveDiscountType(
                    $validated['type'],
                    $request->input('discount_type')
                );

                $validated['discount_value'] = $this->resolveDiscountValue(
                    $validated['type'],
                    $request,
                    $validated
                );

                $settings = $this->buildSettings($request, $validated['type']);
                $validated['settings'] = !empty($settings) ? $settings : null;

                // ✅ Scope
                $scopeData = $this->resolveScope($request, $validated['branch_id'] ?? null);
                $validated['scope_type'] = $scopeData['scope_type'];
                $validated['scope_ids']  = $scopeData['scope_ids'];

                // ✅ Boolean casting
                $validated['is_active']     = $request->boolean('is_active', false);
                $validated['is_auto_apply'] = $request->boolean('is_auto_apply', false);
                $validated['stackable']     = $request->boolean('stackable', false);
                $validated['exclusive']     = $request->boolean('exclusive', false);
// إذا فعّل المشرف العرض يدوياً من الفورم → ارفع القفل
if ($request->boolean('is_active')) {
    $validated['is_manually_disabled'] = false;
}
// إذا عطّله → ضع القفل
else {
    $validated['is_manually_disabled'] = true;
}
                unset($validated['tiers']);

                $promotion->update($validated);
            });
\Illuminate\Support\Facades\Cache::forget('active_promotion_ids');
            return back()->with('success', 'تم تحديث العرض');

        } catch (\Throwable $e) {
            Log::error('فشل تحديث العرض', [
                'promotion_id' => $promotion->id,
                'error'        => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

  

    // ═══════════════════════════════════════════════════════════
    // 8) BULK COUPON GENERATION
    // ═══════════════════════════════════════════════════════════
    public function generateBulk(Request $request, Promotion $promotion): RedirectResponse
    {
        $request->validate([
            'count'  => ['required', 'integer', 'min:1', 'max:10000'],
            'length' => ['nullable', 'integer', 'min:5', 'max:20'],
        ]);

        try {
            $generator = app(BulkCouponGenerator::class);

            $result = $generator->generate(
                $promotion,
                (int) $request->count,
                (int) ($request->length ?? 8)
            );

            return back()->with('success',
                "تم توليد {$result['count']} كود بنجاح. Batch: {$result['batch_id']}"
            );

        } catch (\Throwable $e) {
            Log::error('فشل توليد الأكواد', [
                'promotion_id' => $promotion->id,
                'error'        => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل توليد الأكواد: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Helper Methods
    // ═══════════════════════════════════════════════════════════

    /**
     * ✅ تحديد discount_type
     */
    protected function resolveDiscountType(string $type, ?string $requested): string
    {
        if ($requested && in_array($requested, ['percentage', 'fixed', 'free_item', 'free_shipping'])) {
            return $requested;
        }

        return match ($type) {
            'percentage_discount'  => 'percentage',
            'fixed_discount'       => 'fixed',
            'buy_x_get_y'          => 'free_item',
            'free_shipping'        => 'free_shipping',
            'bundle_discount'      => 'percentage',
            'tiered_discount'      => 'percentage',
            'second_item_discount' => 'percentage',
            'volume_discount'      => 'percentage',
            'cross_sell_discount'  => 'percentage',
            'cheapest_free'        => 'free_item',
            default                => 'percentage',
        };
    }
public function show(Promotion $promotion): View
{
    // تحميل العلاقات اللازمة لتجنب N+1
    $promotion->load(['rules', 'branch.store', 'branch.user', 'createdBy']);
    
    // إحصائيات الاستخدام
    $usageCount = $promotion->usage()->count();
    $usagePercentage = $promotion->usage_limit_total 
        ? min(100, round(($usageCount / $promotion->usage_limit_total) * 100)) 
        : 0;

    return view('admin.promotions.show', compact('promotion', 'usageCount', 'usagePercentage'));
}
    /**
     * ✅ تحديد discount_value
     */
    protected function resolveDiscountValue(string $type, Request $request, array $validated): float
    {
        if (in_array($type, ['percentage_discount', 'fixed_discount', 'bundle_discount', 'volume_discount', 'cross_sell_discount'])) {
            return (float) ($validated['discount_value'] ?? 0);
        }

        if ($type === 'second_item_discount') {
            return (float) ($request->input('get_discount_percent', 50));
        }

        return 0;
    }

    /**
     * ✅ معالجة Scope (Hybrid)
     */
    protected function resolveScope(Request $request, ?int $branchId = null): array
    {
        $scopeType = $request->input('scope_type', 'platform');

        // ✅ التحقق من الصلاحية
        if (!in_array($scopeType, self::ADMIN_SCOPE_TYPES)) {
            $scopeType = 'platform';
        }

        // ✅ أنواع بسيطة (بدون scope_ids)
        if (in_array($scopeType, ['platform', 'branch', 'rules'])) {
            return [
                'scope_type' => $scopeType,
                'scope_ids'  => null,
            ];
        }

        // ✅ أنواع تحتاج scope_ids
        $scopeIds = array_values(array_filter((array) $request->input('scope_ids', []), 'intval'));

        if (empty($scopeIds)) {
            throw new \Exception('يجب اختيار عنصر واحد على الأقل للنطاق المحدد');
        }

        return [
            'scope_type' => $scopeType,
            'scope_ids'  => $scopeIds,
        ];
    }

    /**
     * ✅ بناء Settings (Tiered)
     */
    protected function buildSettings(Request $request, string $type): array
    {
        $settings = [];

        if ($type === 'tiered_discount' && $request->filled('tiers')) {
            $settings['tiers'] = collect($request->tiers)
                ->filter(fn($t) => isset($t['rate']) && $t['rate'] > 0 && isset($t['min_amount']))
                ->map(fn($t) => [
                    'min_amount' => (float) $t['min_amount'],
                    'max_amount' => !empty($t['max_amount']) ? (float) $t['max_amount'] : null,
                    'rate'       => (float) $t['rate'],
                ])
                ->sortBy('min_amount')
                ->values()
                ->toArray();
        }

        if ($type === 'cross_sell_discount') {
            if ($request->filled('required_products')) {
                $settings['required_products'] = (array) $request->required_products;
            }
            if ($request->filled('discounted_products')) {
                $settings['discounted_products'] = (array) $request->discounted_products;
            }
        }

        return $settings;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Validation Rules
    // ═══════════════════════════════════════════════════════════
    protected function rules(?int $ignoreId = null): array
    {
        $typeRule = 'required|in:' . implode(',', self::ADMIN_PROMOTION_TYPES);
        $codeRule = 'nullable|string|max:50|unique:promotions,code'
            . ($ignoreId ? ',' . $ignoreId : '');

        return [
            // ═══ أساسي ═══
            'type'                    => $typeRule,
            'name'                    => 'required|string|max:200',
            'description'             => 'nullable|string|max:2000',
            'code'                    => $codeRule,
            'branch_id'               => 'nullable|exists:branches,id',

            // ═══ التطبيق التلقائي ═══
            'is_auto_apply'           => 'boolean',
            'auto_apply_order'        => 'nullable|integer|min:0|max:100',

            // ═══ الخصم ═══
            'discount_type'           => 'nullable|in:percentage,fixed,free_item,free_shipping',
            'discount_value'          => 'nullable|numeric|min:0',
            'max_discount_amount'     => 'nullable|numeric|min:0',
            'buy_quantity'            => 'nullable|integer|min:1|max:100',
            'get_quantity'            => 'nullable|integer|min:1|max:100',
            'get_discount_percent'    => 'nullable|numeric|min:0|max:100',

            // ═══ الحدود ═══
            'min_order_amount'        => 'nullable|numeric|min:0',
            'max_order_amount'        => 'nullable|numeric|min:0',
            'min_items_quantity'      => 'nullable|integer|min:1',
            'min_quantity'            => 'nullable|integer|min:1|max:10000',
            'max_quantity'            => 'nullable|integer|min:1|max:10000',

            // ═══ الاستخدام ═══
            'usage_limit_total'       => 'nullable|integer|min:1',
            'usage_limit_per_customer'=> 'nullable|integer|min:1',
            'max_uses_per_order'      => 'nullable|integer|min:1|max:20',
            'max_uses_per_product'    => 'nullable|integer|min:1|max:50',

            // ═══ الفترة ═══
            'starts_at'               => 'nullable|date',
            'expires_at'              => 'nullable|date|after:starts_at',
            'is_active'               => 'boolean',

            // ═══ التحكم ═══
            'stackable'               => 'boolean',
            'exclusive'               => 'boolean',
            'priority'                => 'nullable|integer|min:0|max:100',

            // ═══ Scope (Hybrid) ═══
            'scope_type'              => 'required|in:' . implode(',', self::ADMIN_SCOPE_TYPES),
            'scope_ids'               => 'nullable|array|max:2000',
            'scope_ids.*'             => 'integer|min:1',

            // ═══ Settings (Tiered) ═══
            'tiers'                   => 'nullable|array|max:10',
            'tiers.*.min_amount'      => 'required_with:tiers|numeric|min:0',
            'tiers.*.max_amount'      => 'nullable|numeric|min:0',
            'tiers.*.rate'            => 'required_with:tiers|numeric|min:0|max:100',
        ];
    }

    /**
     * ✅ رسائل التحقق
     */
    protected function messages(): array
    {
        return [
            'type.required'            => 'يجب اختيار نوع العرض',
            'name.required'            => 'يجب إدخال اسم العرض',
            'code.unique'              => 'كود الكوبون مستخدم مسبقاً',
            'tiers.max'                => 'يمكنك إضافة 10 مستويات كحد أقصى',
            'tiers.*.rate.max'         => 'نسبة الخصم يجب ألا تتجاوز 100%',
            'scope_ids.max'            => 'لا يمكن اختيار أكثر من 2000 عنصر',
        ];
    }
}
