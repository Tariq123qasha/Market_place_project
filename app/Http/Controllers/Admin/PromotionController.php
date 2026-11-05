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

    // ═══════════════════════════════════════════════════════════
    // 1) INDEX
    // ═══════════════════════════════════════════════════════════
    public function index(Request $request): View
    {
        $promotions = Promotion::with(['branch.store', 'branch.user', 'createdBy'])
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->scope_type, fn($q) => $q->where('scope_type', $request->scope_type))
            ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->is_active !== null && $request->is_active !== '',
                fn($q) => $q->where('is_active', (bool) $request->is_active))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('name', 'like', "%{$request->search}%")
                        ->orWhere('code', 'like', "%{$request->search}%");
                });
            })
            ->orderByDesc('priority')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // ✅ إحصائيات
        $stats = [
            'total'      => Promotion::count(),
            'active'     => Promotion::where('is_active', true)->count(),
            'auto_apply' => Promotion::where('is_auto_apply', true)->count(),
            'exclusive'  => Promotion::where('exclusive', true)->count(),
            'platform'   => Promotion::whereNull('branch_id')->count(),
            'branch'     => Promotion::whereNotNull('branch_id')->count(),
        ];

        $branches = Branch::with('store', 'user')
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        return view('admin.promotions.index', compact('promotions', 'stats', 'branches'));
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
    // 6) TOGGLE
    // ═══════════════════════════════════════════════════════════
    public function toggle(Promotion $promotion): RedirectResponse
{
    $newState = !$promotion->is_active;

    $promotion->update([
        'is_active' => $newState,
        // ✅ إذا أُوقف يدوياً → ضع القفل. إذا أُعيد تفعيله → ارفع القفل
        'is_manually_disabled' => !$newState,
    ]);

    Cache::forget('active_promotion_ids');

    return back()->with('success', 'تم تغيير حالة العرض');
}

    // ═══════════════════════════════════════════════════════════
    // 7) DESTROY
    // ═══════════════════════════════════════════════════════════
    public function destroy(Promotion $promotion): RedirectResponse
    {
        if ($promotion->usage()->exists()) {
            return back()->with('error', 'لا يمكن حذف عرض تم استخدامه');
        }

        $promotion->delete();
\Illuminate\Support\Facades\Cache::forget('active_promotion_ids');
        return redirect()
            ->route('admin.promotions.index')
            ->with('success', 'تم حذف العرض');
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