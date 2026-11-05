<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PromotionController extends Controller
{
    /**
     * ✅ الأنواع المتاحة للفرع
     */
    protected const BRANCH_PROMOTION_TYPES = [
        'percentage_discount',
        'fixed_discount',
        'buy_x_get_y',
        'free_shipping',
        'tiered_discount',
        'second_item_discount',
        'volume_discount',
        'cheapest_free',
    ];

    /**
     * ✅ أنواع النطاق المتاحة للفرع
     */
    protected const BRANCH_SCOPE_TYPES = [
        'branch',
        'category',
        'brand',
        'products',
    ];

    /**
     * ✅ الحد الأقصى للخصم النسبي
     */
    protected const MAX_PERCENTAGE = 50;

    /**
     * ✅ الحد الأقصى للعروض النشطة
     */
    protected const MAX_ACTIVE_PROMOTIONS = 20;

    // ═══════════════════════════════════════════════════════════
    // 1) INDEX
    // ═══════════════════════════════════════════════════════════
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;

        if (!$branch) {
            abort(403, 'حساب فرع غير موجود');
        }

        $promotions = Promotion::where('branch_id', $branch->id)
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->scope_type, fn($q) => $q->where('scope_type', $request->scope_type))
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
            ->paginate(15)
            ->withQueryString();

        // ✅ إحصائيات
        $stats = [
            'total'      => Promotion::where('branch_id', $branch->id)->count(),
            'active'     => Promotion::where('branch_id', $branch->id)->where('is_active', true)->count(),
            'auto_apply' => Promotion::where('branch_id', $branch->id)->where('is_auto_apply', true)->count(),
            'total_used' => (int) Promotion::where('branch_id', $branch->id)->sum('used_count'),
        ];

        return view('branch.promotions.index', compact('promotions', 'stats'));
    }

    // ═══════════════════════════════════════════════════════════
    // 2) CREATE
    // ═══════════════════════════════════════════════════════════
    public function create(): View
    {
        $branch = auth()->user()->branch;

        if (!$branch) {
            abort(403, 'حساب فرع غير موجود');
        }

        return view('branch.promotions.create', [
            'products'   => Product::where('branch_id', $branch->id)
                ->where('status', 'active')
                ->select('id', 'name', 'price', 'sku')
                ->orderBy('name')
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
        $branch = auth()->user()->branch;

        if (!$branch) {
            abort(403, 'حساب فرع غير موجود');
        }

        // ✅ التحقق من الحد الأقصى للعروض النشطة
        $activeCount = Promotion::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->count();

        if ($activeCount >= self::MAX_ACTIVE_PROMOTIONS) {
            return back()->withInput()
                ->with('error', 'لا يمكنك إنشاء أكثر من ' . self::MAX_ACTIVE_PROMOTIONS . ' عرض نشط في نفس الوقت');
        }

        $validated = $request->validate($this->rules(), $this->messages());

        try {
            DB::transaction(function () use ($validated, $request, $branch) {

                // ═══════════════════════════════════════════════════════
                // ✅ 1) تعيين نوع الخصم تلقائياً
                // ═══════════════════════════════════════════════════════
                $validated['discount_type'] = $this->resolveDiscountType(
                    $validated['type'],
                    $request->input('discount_type')
                );

                // ═══════════════════════════════════════════════════════
                // ✅ 2) تعيين قيمة الخصم حسب النوع
                // ═══════════════════════════════════════════════════════
                $validated['discount_value'] = $this->resolveDiscountValue(
                    $validated['type'],
                    $request,
                    $validated
                );

                // ═══════════════════════════════════════════════════════
                // ✅ 3) معالجة Settings (Tiered)
                // ═══════════════════════════════════════════════════════
                $settings = $this->buildSettings($request, $validated['type']);
                if (!empty($settings)) {
                    $validated['settings'] = $settings;
                }

                // ═══════════════════════════════════════════════════════
                // ✅ 4) معالجة Scope (Hybrid)
                // ═══════════════════════════════════════════════════════
                $scopeData = $this->resolveScope($request, $branch->id);
                $validated['scope_type'] = $scopeData['scope_type'];
                $validated['scope_ids']  = $scopeData['scope_ids'];

                // ═══════════════════════════════════════════════════════
                // ✅ 5) تعيين الفرع والمنشئ
                // ═══════════════════════════════════════════════════════
                $validated['branch_id']  = $branch->id;
                $validated['created_by'] = auth()->id();

                // ═══════════════════════════════════════════════════════
                // ✅ 6) Boolean casting
                // ═══════════════════════════════════════════════════════
                $validated['is_active']       = $request->boolean('is_active', true);
                $validated['is_auto_apply']   = $request->boolean('is_auto_apply', false);
                $validated['stackable']       = $request->boolean('stackable', false);
                $validated['exclusive']       = false; // الفرع لا يمكنه إنشاء عرض حصري

                // ═══════════════════════════════════════════════════════
                // ✅ 7) حذف tiers من validated (ذهبت إلى settings)
                // ═══════════════════════════════════════════════════════
                unset($validated['tiers'], $validated['scope_ids_input']);

                // ✅ تحقق أخير
                if (!$validated['is_auto_apply'] && empty($validated['code'])) {
                    throw new \Exception('يجب إما تفعيل التطبيق التلقائي أو تحديد كود للكوبون');
                }

                Promotion::create($validated);
            });

            return redirect()
                ->route('branch.promotions.index')
                ->with('success', 'تم إنشاء العرض بنجاح');

        } catch (\Throwable $e) {
            Log::error('فشل إنشاء عرض الفرع', [
                'branch_id' => $branch->id,
                'error'     => $e->getMessage(),
                'input'     => $request->except(['_token']),
                'trace'     => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 4) EDIT
    // ═══════════════════════════════════════════════════════════
    public function edit(Promotion $promotion): View
    {
        $this->authorizeBranch($promotion);

        $promotion->load('rules');
        $branch = auth()->user()->branch;

        return view('branch.promotions.edit', [
            'promotion'  => $promotion,

            'products'   => Product::where('branch_id', $branch->id)
                ->where('status', 'active')
                ->select('id', 'name', 'price', 'sku')
                ->orderBy('name')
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
        $this->authorizeBranch($promotion);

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

                // ✅ نوع الخصم
                $validated['discount_type'] = $this->resolveDiscountType(
                    $validated['type'],
                    $request->input('discount_type')
                );

                // ✅ قيمة الخصم
                $validated['discount_value'] = $this->resolveDiscountValue(
                    $validated['type'],
                    $request,
                    $validated
                );

                // ✅ Settings
                $settings = $this->buildSettings($request, $validated['type']);
                $validated['settings'] = !empty($settings) ? $settings : null;

                // ✅ Scope
                $scopeData = $this->resolveScope($request, $promotion->branch_id);
                $validated['scope_type'] = $scopeData['scope_type'];
                $validated['scope_ids']  = $scopeData['scope_ids'];

                // ✅ Boolean casting
                $validated['is_active']     = $request->boolean('is_active', false);
                $validated['is_auto_apply'] = $request->boolean('is_auto_apply', false);
                $validated['stackable']     = $request->boolean('stackable', false);
                // ⚠️ لا تغيّر branch_id أو exclusive

                unset($validated['tiers']);

                $promotion->update($validated);
            });

            return back()->with('success', 'تم تحديث العرض');

        } catch (\Throwable $e) {
            Log::error('فشل تحديث عرض الفرع', [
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
        $this->authorizeBranch($promotion);

        $promotion->update(['is_active' => !$promotion->is_active]);

        return back()->with('success', 'تم تغيير حالة العرض');
    }

    // ═══════════════════════════════════════════════════════════
    // 7) DESTROY
    // ═══════════════════════════════════════════════════════════
    public function destroy(Promotion $promotion): RedirectResponse
    {
        $this->authorizeBranch($promotion);

        if ($promotion->usage()->exists()) {
            return back()->with('error', 'لا يمكن حذف عرض تم استخدامه');
        }

        $promotion->delete();

        return redirect()
            ->route('branch.promotions.index')
            ->with('success', 'تم حذف العرض');
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Helper Methods
    // ═══════════════════════════════════════════════════════════

    /**
     * ✅ تحديد discount_type حسب نوع العرض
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
            'tiered_discount'      => 'percentage',
            'second_item_discount' => 'percentage',
            'volume_discount'      => 'percentage',
            'cheapest_free'        => 'free_item',
            default                => 'percentage',
        };
    }

    /**
     * ✅ تحديد discount_value حسب النوع
     */
    protected function resolveDiscountValue(string $type, Request $request, array $validated): float
    {
        if (in_array($type, ['percentage_discount', 'fixed_discount', 'volume_discount'])) {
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
  protected function resolveScope(Request $request, int $branchId): array
{
    $scopeType = $request->input('scope_type', 'branch');

    // ✅ التحقق من الصلاحية
    if (!in_array($scopeType, self::BRANCH_SCOPE_TYPES)) {
        $scopeType = 'branch';
    }

    // ✅ للأنواع البسيطة
    if (in_array($scopeType, ['branch'])) {
        return [
            'scope_type' => $scopeType,
            'scope_ids'  => null,
        ];
    }

    // ✅ للأنواع التي تحتاج scope_ids
    $scopeIds = array_values(array_filter(
        array_map('intval', (array) $request->input('scope_ids', [])),
        fn($id) => $id > 0
    ));

    // 🔴 إذا كانت scope_type تتطلب IDs لكن لا توجد → تحويل إلى branch
    if (empty($scopeIds)) {
        \Log::warning("⚠️ [Promotion] scope_ids فارغة مع scope_type = {$scopeType} — تحويل إلى branch", [
            'branch_id' => $branchId,
        ]);

        return [
            'scope_type' => 'branch',
            'scope_ids'  => null,
        ];
    }

    // ✅ التحقق من الملكية (products)
    if ($scopeType === 'products') {
        $validIds = Product::where('branch_id', $branchId)
            ->whereIn('id', $scopeIds)
            ->pluck('id')
            ->toArray();

        if (count($validIds) !== count($scopeIds)) {
            throw new \Exception('بعض المنتجات المختارة لا تنتمي لمتجرك');
        }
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

        return $settings;
    }

    /**
     * ✅ Authorization
     */
    protected function authorizeBranch(Promotion $promotion): void
    {
        $branch = auth()->user()->branch;

        if (!$branch || $promotion->branch_id !== $branch->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا العرض');
        }
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Validation Rules
    // ═══════════════════════════════════════════════════════════
    protected function rules(?int $ignoreId = null): array
    {
        $typeRule = 'required|in:' . implode(',', self::BRANCH_PROMOTION_TYPES);
        $codeRule = 'nullable|string|max:50|unique:promotions,code'
            . ($ignoreId ? ',' . $ignoreId : '');

        return [
            // ═══ أساسي ═══
            'type'                    => $typeRule,
            'name'                    => 'required|string|max:200',
            'description'             => 'nullable|string|max:2000',
            'code'                    => $codeRule,

            // ═══ التطبيق التلقائي ═══
            'is_auto_apply'           => 'boolean',
            'auto_apply_order'        => 'nullable|integer|min:0|max:100',

            // ═══ الخصم ═══
            'discount_type'           => 'nullable|in:percentage,fixed,free_item,free_shipping',
            'discount_value'          => 'nullable|numeric|min:0|max:' . self::MAX_PERCENTAGE,
            'max_discount_amount'     => 'nullable|numeric|min:0',
            'buy_quantity'            => 'nullable|integer|min:1|max:100',
            'get_quantity'            => 'nullable|integer|min:1|max:100',
            'get_discount_percent'    => 'nullable|numeric|min:0|max:' . self::MAX_PERCENTAGE,

            // ═══ الحدود ═══
            'min_order_amount'        => 'nullable|numeric|min:0',
            'max_order_amount'        => 'nullable|numeric|min:0',
            'min_items_quantity'      => 'nullable|integer|min:1',
            'min_quantity'            => 'nullable|integer|min:1|max:1000',
            'max_quantity'            => 'nullable|integer|min:1|max:1000',

            // ═══ الاستخدام ═══
            'usage_limit_total'       => 'nullable|integer|min:1',
            'usage_limit_per_customer'=> 'nullable|integer|min:1',
            'max_uses_per_order'      => 'nullable|integer|min:1|max:5',
            'max_uses_per_product'    => 'nullable|integer|min:1|max:10',

            // ═══ الفترة ═══
            'starts_at'               => 'nullable|date',
            'expires_at'              => 'nullable|date|after:starts_at',
            'is_active'               => 'boolean',

            // ═══ التحكم ═══
            'stackable'               => 'boolean',
            'priority'                => 'nullable|integer|min:0|max:100',

            // ═══ Scope (Hybrid) ═══
            'scope_type'              => 'required|in:' . implode(',', self::BRANCH_SCOPE_TYPES),
            'scope_ids'               => 'nullable|array|max:500',
            'scope_ids.*'             => 'integer|min:1',

            // ═══ Settings (Tiered) ═══
            'tiers'                   => 'nullable|array|max:10',
            'tiers.*.min_amount'      => 'required_with:tiers|numeric|min:0',
            'tiers.*.max_amount'      => 'nullable|numeric|min:0',
            'tiers.*.rate'            => 'required_with:tiers|numeric|min:0|max:' . self::MAX_PERCENTAGE,
        ];
    }

    /**
     * ✅ رسائل التحقق
     */
    protected function messages(): array
    {
        return [
            'discount_value.max'       => 'لا يمكن للفرع إنشاء خصم يزيد عن ' . self::MAX_PERCENTAGE . '%',
            'get_discount_percent.max' => 'نسبة الخصم يجب ألا تتجاوز ' . self::MAX_PERCENTAGE . '%',
            'tiers.*.rate.max'         => 'نسبة الخصم في كل مستوى يجب ألا تتجاوز ' . self::MAX_PERCENTAGE . '%',
            'tiers.max'                => 'يمكنك إضافة 10 مستويات كحد أقصى',
            'max_uses_per_order.max'   => 'الحد الأقصى 5 مرات في الطلب الواحد',
            'scope_ids.max'            => 'لا يمكن اختيار أكثر من 500 عنصر',
            'scope_ids.*.integer'      => 'القيم المختارة يجب أن تكون صحيحة',
        ];
    }
}