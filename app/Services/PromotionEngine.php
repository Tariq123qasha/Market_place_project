<?php

namespace App\Services;

use App\Enums\PromotionRuleType;
use App\Enums\PromotionType;
use App\Exceptions\PromotionException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\GeneratedCoupon;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromotionEngine
{
    // ✅ Lazy loading
    private ?Collection $activePromotions = null;

    /**
     * ✅ الحصول على العروض النشطة (Lazy)
     */
    private function getActivePromotions(): Collection
    {
        return $this->activePromotions ??= $this->loadActivePromotions();
    }

    /**
     * ✅ تحميل العروض النشطة من الكاش
     */
    private function loadActivePromotions(): Collection
{
    $promotionIds = Cache::remember('active_promotion_ids', 300, function () {
        return Promotion::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->orderByDesc('priority')
            ->pluck('id')
            ->all();
    });

    if (empty($promotionIds)) {
        return collect();
    }

    return Promotion::with('rules')
        ->whereIn('id', $promotionIds)
        ->where('is_active', true) // ✅ إضافة هذا الشرط الحاسم
        ->where(function ($q) { // ✅ وتأكيد التواريخ
            $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
        })
        ->orderByDesc('priority')
        ->get();
}

    // ═══════════════════════════════════════════════════════════
    // ✅ الحساب الرئيسي
    // ═══════════════════════════════════════════════════════════
    public function calculate(Cart $cart, ?string $couponCode = null, ?Customer $customer = null): array
    {
        $autoDiscounts = $this->applyAutoPromotions($cart, $customer);

        $couponDiscount = $couponCode
            ? $this->applyCoupon($cart, $couponCode, $customer)
            : null;

        $totalDiscount = $autoDiscounts['total'] + ($couponDiscount['discount'] ?? 0);

        // ✅ لا يتجاوز الإجمالي
        $totalDiscount = min($totalDiscount, $cart->subtotal);

        return [
            'auto_promotions'         => $autoDiscounts['applied'],
            'coupon'                  => $couponDiscount,
            'total_discount'          => round($totalDiscount, 2),
            'subtotal_after_discount' => round($cart->subtotal - $totalDiscount, 2),
        ];
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ العروض التلقائية
    // ═══════════════════════════════════════════════════════════
    private function applyAutoPromotions(Cart $cart, ?Customer $customer): array
    {
        $applied  = [];
        $total    = 0;
        $exclusiveApplied = false;

        $promotions = $this->getActivePromotions()
            ->where('is_auto_apply', true)
            ->sortByDesc('priority');

        foreach ($promotions as $promotion) {

            // ✅ إذا تم تطبيق عرض حصري، توقف
            if ($exclusiveApplied) {
                break;
            }

            // ✅ فحص الأهلية (مع Branch Scoping)
            if (!$this->checkEligibility($promotion, $cart, $customer)) {
                continue;
            }

            // ✅ حساب الخصم (مع Branch Scoping)
            $discount = $this->calculateDiscount($promotion, $cart, $customer);

            if ($discount <= 0) {
                continue;
            }

            $applied[] = [
                'promotion' => $promotion,
                'discount'  => $discount,
                'type'      => 'auto',
                'branch_id' => $promotion->branch_id,
            ];

            $total += $discount;

            // ✅ إذا كان حصري → توقف
            if ($promotion->exclusive) {
                $exclusiveApplied = true;
            }

            // ✅ إذا لم يكن قابل للدمج → توقف
            if (!$promotion->stackable) {
                break;
            }
        }

        return ['applied' => $applied, 'total' => round($total, 2)];
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ الكوبون
    // ═══════════════════════════════════════════════════════════
// ═══════════════════════════════════════════════════════════
// ✅ الكوبون (Case-Insensitive Fix)
// ═══════════════════════════════════════════════════════════
private function applyCoupon(Cart $cart, string $couponCode, ?Customer $customer): ?array
{
    // ✅ البحث غير الحساس لحالة الأحرف (يدعم k و K)
    // نستخدم LOWER() على العمود و strtolower() على المدخل
    $normalizedCode = strtolower(trim($couponCode));

    $promotion = Promotion::whereRaw('LOWER(code) = ?', [$normalizedCode])
        ->where('is_active', true)
        ->where(function ($q) {
            $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
        })
        ->with('rules')
        ->first();

    // ✅ إذا لم يُعثر على الكوبون (غير موجود / معطل / منتهي / لم يبدأ)
    if (!$promotion) {
        // 🔍 تشخيص دقيق: نحاول معرفة السبب الحقيقي
        $existing = Promotion::whereRaw('LOWER(code) = ?', [$normalizedCode])->first();

        if (!$existing) {
            throw PromotionException::invalidCoupon();
        }

        // الكود موجود لكن فشل في أحد الشروط
        if (!$existing->is_active) {
            throw new PromotionException('هذا الكوبون معطل حالياً');
        }

        if ($existing->starts_at && $existing->starts_at->isFuture()) {
            throw new PromotionException(
                'هذا الكوبون لم يبدأ بعد — يبدأ في ' . $existing->starts_at->format('Y-m-d H:i')
            );
        }

        if ($existing->expires_at && $existing->expires_at->isPast()) {
            throw new PromotionException(
                'انتهت صلاحية هذا الكوبون في ' . $existing->expires_at->format('Y-m-d H:i')
            );
        }

        throw PromotionException::invalidCoupon();
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ فحص الأهلية مع رسائل محددة
    // ═══════════════════════════════════════════════════════════
    $eligibility = $this->checkEligibilityWithReason($promotion, $cart, $customer);

    if (!$eligibility['eligible']) {
        throw new PromotionException($eligibility['reason']);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ حساب الخصم
    // ═══════════════════════════════════════════════════════════
    $discount = $this->calculateDiscount($promotion, $cart, $customer);

    if ($discount <= 0) {
        // ✅ رسالة دقيقة حسب نوع الكوبون
        $reason = $this->getWhyZeroDiscount($promotion, $cart, $customer);
        throw new PromotionException($reason);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ إرجاع النتيجة
    // ═══════════════════════════════════════════════════════════
    return [
        'promotion' => $promotion,
        'discount'  => $discount,
        'type'      => 'coupon',
        'branch_id' => $promotion->branch_id,
    ];
}
/**
 * ✅ شرح دقيق: لماذا الخصم = 0؟
 */
private function getWhyZeroDiscount(Promotion $promotion, Cart $cart, ?Customer $customer): string
{
    $eligibleItems = $this->getEligibleItems($promotion, $cart);

    return match (PromotionType::tryFrom($promotion->type)) {

        PromotionType::BUY_X_GET_Y => (function () use ($promotion, $eligibleItems) {
            $totalQty = (int) $eligibleItems->sum('quantity');
            $buyQty   = (int) ($promotion->buy_quantity ?? 1);
            $getQty   = (int) ($promotion->get_quantity ?? 1);
            $setSize  = $buyQty + $getQty;

            if ($setSize <= 0) {
                return 'إعدادات الكوبون غير صحيحة (buy/get quantity)';
            }

            if ($totalQty < $setSize) {
                $needed = $setSize - $totalQty;
                return "اشترِ {$buyQty} واحصل على {$getQty} مجاناً — أضف {$needed} قطعة أخرى للتفعيل (لديك {$totalQty} من {$setSize})";
            }

            return 'لم تتحقق شروط الكوبون (كمية غير صالحة)';
        })(),

        PromotionType::TIERED_DISCOUNT => (function () use ($promotion, $eligibleItems) {
            $tiers = $promotion->settings['tiers'] ?? [];

            if (empty($tiers)) {
                return 'لم يتم إعداد مستويات الخصم — يرجى تعديل الكوبون';
            }

            $subtotal = $eligibleItems->sum('total_price');
            $minTier = collect($tiers)->min('min_amount');

            if ($subtotal < $minTier) {
                $needed = $minTier - $subtotal;
                return "الحد الأدنى للخصم المتدرج " . number_format($minTier, 2) . " ر.س — أضف " . number_format($needed, 2) . " ر.س";
            }

            return 'لا يوجد مستوى خصم يطابق قيمتك الحالية';
        })(),

        PromotionType::VOLUME_DISCOUNT => (function () use ($promotion, $eligibleItems) {
            $totalQty = (int) $eligibleItems->sum('quantity');
            $minQty   = (int) ($promotion->min_quantity ?? 0);

            if ($minQty > 0 && $totalQty < $minQty) {
                $needed = $minQty - $totalQty;
                return "خصم الكمية يبدأ من {$minQty} قطعة — أضف {$needed} قطعة أخرى (لديك {$totalQty})";
            }

            return 'الكمية الحالية لا تستحق الخصم';
        })(),

        PromotionType::CHEAPEST_FREE => (function () use ($promotion, $eligibleItems) {
            $totalQty = (int) $eligibleItems->sum('quantity');
            $buyQty   = (int) ($promotion->buy_quantity ?? 3);

            if ($totalQty < $buyQty) {
                $needed = $buyQty - $totalQty;
                return "اشترِ {$buyQty} للحصول على الأرخص مجاناً — أضف {$needed} قطعة أخرى (لديك {$totalQty})";
            }

            return 'لا يمكن تطبيق عرض الأرخص مجاناً';
        })(),

        PromotionType::SECOND_ITEM_DISCOUNT => (function () use ($promotion, $eligibleItems) {
            $percent = (float) ($promotion->get_discount_percent ?? 0);
            $qty = (int) $eligibleItems->sum('quantity');

            if ($percent <= 0) {
                return 'نسبة خصم القطعة الثانية غير محددة';
            }

            if ($qty < 2) {
                return "خصم القطعة الثانية يحتاج قطعتين على الأقل (لديك {$qty})";
            }

            return 'لا يوجد خصم قابل للتطبيق';
        })(),

        PromotionType::FREE_SHIPPING => (function () use ($cart, $eligibleItems) {
            if ($eligibleItems->isEmpty()) {
                return 'لا توجد منتجات مؤهلة للشحن المجاني في سلتك';
            }

            if (($cart->shipping_total ?? 0) <= 0) {
                return 'لم يتم حساب تكلفة الشحن بعد — اختر عنوان التوصيل أولاً';
            }

            return 'لا يمكن تطبيق الشحن المجاني';
        })(),

        default => (function () use ($promotion) {
            if (($promotion->discount_value ?? 0) <= 0) {
                return 'قيمة الخصم صفر — يرجى تعديل الكوبون';
            }

            return 'الكوبون لا ينطبق على المنتجات المختارة';
        })(),
    };
}
/**
 * ✅ فحص الأهلية مع تفاصيل السبب
 */
private function checkEligibilityWithReason(
    Promotion $promotion,
    Cart $cart,
    ?Customer $customer
): array {
    // 1) حد الاستخدام الإجمالي
    if ($promotion->usage_limit_total
        && $promotion->used_count >= $promotion->usage_limit_total) {
        return ['eligible' => false, 'reason' => 'انتهت صلاحية الكوبون — تم استنفاد حد الاستخدام الإجمالي'];
    }

    // 2) حد لكل عميل
    if ($promotion->usage_limit_per_customer && $customer) {
        $used = PromotionUsage::where('promotion_id', $promotion->id)
            ->where('customer_id', $customer->id)
            ->count();

        if ($used >= $promotion->usage_limit_per_customer) {
            return ['eligible' => false, 'reason' => 'لقد استخدمت هذا الكوبون من قبل بالعدد المسموح'];
        }
    }

    // 3) الحد الأدنى للطلب
    if ($promotion->min_order_amount && $cart->subtotal < $promotion->min_order_amount) {
        $diff = $promotion->min_order_amount - $cart->subtotal;
        return ['eligible' => false, 'reason' => 'الحد الأدنى للطلب ' . number_format($promotion->min_order_amount, 2) . ' ر.س — أضف ' . number_format($diff, 2) . ' ر.س'];
    }

    // 4) الحد الأقصى للطلب
    if ($promotion->max_order_amount && $cart->subtotal > $promotion->max_order_amount) {
        return ['eligible' => false, 'reason' => 'قيمة الطلب تتجاوز الحد الأقصى (' . number_format($promotion->max_order_amount, 2) . ' ر.س)'];
    }

    // 5) ═══ العناصر المؤهلة (Branch Scoping) ═══
    $eligibleItems = $this->getEligibleItems($promotion, $cart);

    if ($eligibleItems->isEmpty()) {
        // ✅ رسائل مفصلة حسب السبب
        if ($promotion->branch_id) {
            $branchName = $promotion->branch?->store?->name
                ?? $promotion->branch?->user?->full_name
                ?? 'فرع معين';

            // هل السلة تحتوي منتجات من هذا الفرع؟
            $hasBranchItems = $cart->items->where('branch_id', $promotion->branch_id)->isNotEmpty();

            if (!$hasBranchItems) {
                return [
                    'eligible' => false,
                    'reason' => "هذا الكوبون خاص بـ ({$branchName}) — سلتك لا تحتوي منتجات من هذا الفرع",
                ];
            }

            return [
                'eligible' => false,
                'reason' => 'الكوبون لا ينطبق على منتجات هذا الفرع في سلتك',
            ];
        }

        return ['eligible' => false, 'reason' => 'الكوبون لا ينطبق على أي منتج في سلتك'];
    }

    // 6) قواعد
    foreach ($promotion->rules as $rule) {
        $result = $this->evaluateRuleWithReason($rule, $cart, $customer, $eligibleItems);

        if (!$result['passed']) {
            return ['eligible' => false, 'reason' => $result['reason']];
        }
    }

    return ['eligible' => true, 'reason' => null];
}

/**
 * ✅ تقييم القاعدة مع سبب
 */
private function evaluateRuleWithReason(
    $rule,
    Cart $cart,
    ?Customer $customer,
    Collection $eligibleItems
): array {
    $type = PromotionRuleType::tryFrom($rule->rule_type);
    $value = $rule->rule_value ?? [];

    $passed = match ($type) {
        PromotionRuleType::INCLUDE_PRODUCTS     => $eligibleItems->whereIn('product_id', $value)->isNotEmpty(),
        PromotionRuleType::INCLUDE_CATEGORIES   => $eligibleItems->filter(fn($i) => in_array($i->product?->category_id, $value))->isNotEmpty(),
        PromotionRuleType::INCLUDE_BRANDS       => $eligibleItems->filter(fn($i) => in_array($i->product?->brand_id, $value))->isNotEmpty(),
        PromotionRuleType::INCLUDE_BRANCHES      => $eligibleItems->whereIn('branch_id', $value)->isNotEmpty(),
        PromotionRuleType::EXCLUDE_PRODUCTS     => $eligibleItems->whereIn('product_id', $value)->isEmpty(),
        PromotionRuleType::EXCLUDE_CATEGORIES   => $eligibleItems->filter(fn($i) => in_array($i->product?->category_id, $value))->isEmpty(),
        PromotionRuleType::EXCLUDE_BRANDS       => $eligibleItems->filter(fn($i) => in_array($i->product?->brand_id, $value))->isEmpty(),
        PromotionRuleType::EXCLUDE_BRANCHES      => $eligibleItems->whereIn('branch_id', $value)->isEmpty(),
        PromotionRuleType::MIN_PRODUCT_PRICE    => $eligibleItems->min('unit_price') >= (float) ($value[0] ?? 0),
        PromotionRuleType::MAX_PRODUCT_PRICE    => $eligibleItems->max('unit_price') <= (float) ($value[0] ?? 0),
        PromotionRuleType::MIN_QUANTITY         => $eligibleItems->sum('quantity') >= (int) ($value[0] ?? 1),
        PromotionRuleType::MAX_QUANTITY         => $eligibleItems->sum('quantity') <= (int) ($value[0] ?? PHP_INT_MAX),
        PromotionRuleType::FIRST_ORDER_ONLY     => $customer && $customer->total_orders === 0,
        PromotionRuleType::SPECIFIC_CUSTOMERS   => $customer && in_array($customer->id, $value),
        PromotionRuleType::CUSTOMER_TIERS       => $customer && in_array($customer->loyalty_tier, $value),
        PromotionRuleType::CUSTOMER_SEGMENTS    => $customer && in_array($customer->customer_segment, $value),
        PromotionRuleType::REQUIRED_PRODUCTS    => $this->hasAllRequiredProducts($cart, $rule),
        default => true,
    };

    if ($passed) {
        return ['passed' => true, 'reason' => null];
    }

    // ✅ رسالة الخطأ حسب القاعدة
    $reason = match ($type) {
        PromotionRuleType::INCLUDE_PRODUCTS     => 'الكوبون ينطبق على منتجات محددة فقط',
        PromotionRuleType::INCLUDE_CATEGORIES   => 'الكوبون ينطبق على تصنيفات معينة فقط',
        PromotionRuleType::INCLUDE_BRANDS       => 'الكوبون ينطبق على علامات تجارية محددة',
        PromotionRuleType::INCLUDE_BRANCHES      => 'الكوبون ينطبق على فروع محددين',
        PromotionRuleType::EXCLUDE_PRODUCTS     => 'الكوبون لا ينطبق على بعض منتجات سلتك',
        PromotionRuleType::EXCLUDE_CATEGORIES   => 'سلتك تحتوي على تصنيفات غير مسموح بها لهذا الكوبون',
        PromotionRuleType::EXCLUDE_BRANDS       => 'سلتك تحتوي على علامات تجارية غير مسموح بها',
        PromotionRuleType::EXCLUDE_BRANCHES      => 'سلتك تحتوي على فروع غير مسموح بهم',
        PromotionRuleType::MIN_PRODUCT_PRICE    => 'بعض منتجاتك أقل من الحد الأدنى للسعر',
        PromotionRuleType::MAX_PRODUCT_PRICE    => 'بعض منتجاتك أعلى من الحد الأقصى للسعر',
        PromotionRuleType::MIN_QUANTITY         => 'الكمية المطلوبة غير كافية',
        PromotionRuleType::MAX_QUANTITY         => 'الكمية تتجاوز الحد المسموح',
        PromotionRuleType::FIRST_ORDER_ONLY     => 'هذا الكوبون للطلبات الأولى فقط',
        PromotionRuleType::SPECIFIC_CUSTOMERS   => 'هذا الكوبون لعملاء محددين فقط',
        PromotionRuleType::CUSTOMER_TIERS       => 'هذا الكوبون متاح لفئات ولاء معينة',
        PromotionRuleType::CUSTOMER_SEGMENTS    => 'هذا الكوبون متاح لشرائح عملاء معينة',
        PromotionRuleType::REQUIRED_PRODUCTS    => 'يجب إضافة منتجات محددة للسلة أولاً',
        default => 'الكوبون غير قابل للتطبيق على سلتك',
    };

    return ['passed' => false, 'reason' => $reason];
}

    // ═══════════════════════════════════════════════════════════
    // ✅ فحص الأهلية الكامل
    // ═══════════════════════════════════════════════════════════
    private function checkEligibility(Promotion $promotion, Cart $cart, ?Customer $customer): bool
    {
        // 1) حدود الاستخدام الإجمالية
        if ($promotion->usage_limit_total
            && $promotion->used_count >= $promotion->usage_limit_total) {
            return false;
        }

        // 2) حدود الاستخدام لكل عميل
        if ($promotion->usage_limit_per_customer && $customer) {
            $used = PromotionUsage::where('promotion_id', $promotion->id)
                ->where('customer_id', $customer->id)
                ->count();

            if ($used >= $promotion->usage_limit_per_customer) {
                return false;
            }
        }

        // 3) الحد الأدنى للطلب
        if ($promotion->min_order_amount && $cart->subtotal < $promotion->min_order_amount) {
            return false;
        }

        // 4) الحد الأقصى للطلب
        if ($promotion->max_order_amount && $cart->subtotal > $promotion->max_order_amount) {
            return false;
        }

        // ✅ 5) فحص وجود عناصر مؤهلة (مع Branch Scoping)
        $eligibleItems = $this->getEligibleItems($promotion, $cart);

        if ($eligibleItems->isEmpty()) {
            return false;
        }

        // 6) قواعد العرض
        foreach ($promotion->rules as $rule) {
            if (!$this->evaluateRule($rule, $cart, $customer, $eligibleItems)) {
                return false;
            }
        }

        return true;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ تقييم القاعدة
    // ═══════════════════════════════════════════════════════════
    private function evaluateRule($rule, Cart $cart, ?Customer $customer, Collection $eligibleItems): bool
    {
        $type = PromotionRuleType::tryFrom($rule->rule_type);

        return match ($type) {
            // ═══ INCLUDE ═══
            PromotionRuleType::INCLUDE_PRODUCTS     => $eligibleItems->whereIn('product_id', $rule->rule_value ?? [])->isNotEmpty(),
            PromotionRuleType::INCLUDE_CATEGORIES   => $eligibleItems->filter(fn($i) => in_array($i->product?->category_id, $rule->rule_value ?? []))->isNotEmpty(),
            PromotionRuleType::INCLUDE_BRANDS       => $eligibleItems->filter(fn($i) => in_array($i->product?->brand_id, $rule->rule_value ?? []))->isNotEmpty(),
            PromotionRuleType::INCLUDE_BRANCHES      => $eligibleItems->whereIn('branch_id', $rule->rule_value ?? [])->isNotEmpty(),

            // ═══ EXCLUDE (منطق صحيح: لا يوجد أي عنصر مستبعد) ═══
            PromotionRuleType::EXCLUDE_PRODUCTS     => $eligibleItems->whereIn('product_id', $rule->rule_value ?? [])->isEmpty(),
            PromotionRuleType::EXCLUDE_CATEGORIES   => $eligibleItems->filter(fn($i) => in_array($i->product?->category_id, $rule->rule_value ?? []))->isEmpty(),
            PromotionRuleType::EXCLUDE_BRANDS       => $eligibleItems->filter(fn($i) => in_array($i->product?->brand_id, $rule->rule_value ?? []))->isEmpty(),
            PromotionRuleType::EXCLUDE_BRANCHES      => $eligibleItems->whereIn('branch_id', $rule->rule_value ?? [])->isEmpty(),

            // ═══ PRICE ═══
            PromotionRuleType::MIN_PRODUCT_PRICE    => $eligibleItems->min('unit_price') >= (float) ($rule->rule_value[0] ?? 0),
            PromotionRuleType::MAX_PRODUCT_PRICE    => $eligibleItems->max('unit_price') <= (float) ($rule->rule_value[0] ?? 0),

            // ═══ QUANTITY ═══
            PromotionRuleType::MIN_QUANTITY         => $eligibleItems->sum('quantity') >= (int) ($rule->rule_value[0] ?? 1),
            PromotionRuleType::MAX_QUANTITY         => $eligibleItems->sum('quantity') <= (int) ($rule->rule_value[0] ?? PHP_INT_MAX),

            // ═══ CUSTOMER ═══
            PromotionRuleType::FIRST_ORDER_ONLY     => $customer && $customer->total_orders === 0,
            PromotionRuleType::SPECIFIC_CUSTOMERS   => $customer && in_array($customer->id, $rule->rule_value ?? []),
            PromotionRuleType::CUSTOMER_TIERS       => $customer && in_array($customer->loyalty_tier, $rule->rule_value ?? []),
            PromotionRuleType::CUSTOMER_SEGMENTS    => $customer && in_array($customer->customer_segment, $rule->rule_value ?? []),

            // ═══ CROSS-SELL ═══
            PromotionRuleType::REQUIRED_PRODUCTS    => $this->hasAllRequiredProducts($cart, $rule),
            PromotionRuleType::DISCOUNTED_PRODUCTS  => true, // يُعالج في getEligibleItems

            default => true,
        };
    }

    /**
     * ✅ هل السلة تحتوي كل المنتجات المطلوبة؟
     */
    private function hasAllRequiredProducts(Cart $cart, $rule): bool
    {
        $requiredIds = $rule->rule_value ?? [];

        if (empty($requiredIds)) {
            return true;
        }

        $cartProductIds = $cart->items->pluck('product_id')->unique();

        return collect($requiredIds)->every(fn($id) => $cartProductIds->contains($id));
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ العناصر المؤهلة (مع Branch Scoping)
    // ═══════════════════════════════════════════════════════════
  /**
 * ✅ فلترة العناصر المؤهلة للعرض
 *
 * الأولويات:
 *  1. Branch Scoping (الأساس)
 *  2. Scope-based filtering (سريع)
 *  3. Rule-based filtering (متقدم)
 */
private function getEligibleItems(Promotion $promotion, Cart $cart): Collection
{
    $items = $cart->items;

    // ═══════════════════════════════════════════════════════════
    // ✅ 1) Branch Scoping
    // ═══════════════════════════════════════════════════════════
    if ($promotion->branch_id) {
        $items = $items->where('branch_id', $promotion->branch_id);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 2) Scope Filtering
    // ═══════════════════════════════════════════════════════════
    $scopeType = $promotion->scope_type ?? 'branch';
    $scopeIds  = collect($promotion->scope_ids ?? [])
        ->filter()
        ->map(fn($id) => (int) $id)
        ->values()
        ->toArray();

    // ⚠️ Fallback ذكي: إذا كان scope_type يتطلب IDs لكنها فارغة
    //                  → تحويل تلقائي إلى 'branch' scope
    if (in_array($scopeType, ['products', 'category', 'brand']) && empty($scopeIds)) {
        \Log::warning("⚠️ [Promotion] scope_ids فارغة مع scope_type = {$scopeType} — تحويل تلقائي إلى branch scope", [
            'promotion_id' => $promotion->id,
            'code'         => $promotion->code,
        ]);

        $scopeType = 'branch';
    }

    $items = match ($scopeType) {
        'platform', 'branch' => $items,

        'products' => $items->filter(function ($item) use ($scopeIds) {
            return in_array((int) $item->product_id, $scopeIds, true);
        }),

        'category' => $items->filter(function ($item) use ($scopeIds) {
            return $item->product
                && in_array((int) $item->product->category_id, $scopeIds, true);
        }),

        'brand' => $items->filter(function ($item) use ($scopeIds) {
            return $item->product
                && in_array((int) $item->product->brand_id, $scopeIds, true);
        }),

        'rules' => $this->applyRuleFilters($items, $promotion),

        default => $items,
    };

    // ═══════════════════════════════════════════════════════════
    // ✅ 3) قواعد إضافية
    // ═══════════════════════════════════════════════════════════
    if (!in_array($scopeType, ['rules', 'products', 'category', 'brand'])
        && $promotion->rules->isNotEmpty()) {
        $items = $this->applyPriceAndQuantityFilters($items, $promotion);
    }

    return $items->values();
}

/**
 * ✅ فلترة بالقواعد (scope_type = 'rules')
 */
private function applyRuleFilters(Collection $items, Promotion $promotion): Collection
{
    foreach ($promotion->rules as $rule) {
        $type = PromotionRuleType::tryFrom($rule->rule_type);
        $value = $rule->rule_value ?? [];

        $items = match ($type) {
            // INCLUDE
            PromotionRuleType::INCLUDE_PRODUCTS    => $items->whereIn('product_id', $value),
            PromotionRuleType::INCLUDE_CATEGORIES  => $items->filter(fn($i) => in_array($i->product?->category_id, $value)),
            PromotionRuleType::INCLUDE_BRANDS      => $items->filter(fn($i) => in_array($i->product?->brand_id, $value)),
            PromotionRuleType::INCLUDE_BRANCHES     => $items->whereIn('branch_id', $value),

            // EXCLUDE
            PromotionRuleType::EXCLUDE_PRODUCTS    => $items->whereNotIn('product_id', $value),
            PromotionRuleType::EXCLUDE_CATEGORIES  => $items->filter(fn($i) => !in_array($i->product?->category_id, $value)),
            PromotionRuleType::EXCLUDE_BRANDS      => $items->filter(fn($i) => !in_array($i->product?->brand_id, $value)),
            PromotionRuleType::EXCLUDE_BRANCHES     => $items->whereNotIn('branch_id', $value),

            // PRICE
            PromotionRuleType::MIN_PRODUCT_PRICE   => $items->where('unit_price', '>=', (float) ($value[0] ?? 0)),
            PromotionRuleType::MAX_PRODUCT_PRICE   => $items->where('unit_price', '<=', (float) ($value[0] ?? 0)),

            // CROSS-SELL
            PromotionRuleType::DISCOUNTED_PRODUCTS => $items->whereIn('product_id', $value),

            default => $items,
        };
    }

    return $items;
}

/**
 * ✅ فلترة بالأسعار والكميات (تعمل بجانب scope)
 */
private function applyPriceAndQuantityFilters(Collection $items, Promotion $promotion): Collection
{
    foreach ($promotion->rules as $rule) {
        $type = PromotionRuleType::tryFrom($rule->rule_type);
        $value = $rule->rule_value ?? [];

        $items = match ($type) {
            PromotionRuleType::MIN_PRODUCT_PRICE => $items->where('unit_price', '>=', (float) ($value[0] ?? 0)),
            PromotionRuleType::MAX_PRODUCT_PRICE => $items->where('unit_price', '<=', (float) ($value[0] ?? 0)),
            default => $items,
        };
    }

    return $items;
}

    // ═══════════════════════════════════════════════════════════
    // ✅ حساب الخصم
    // ═══════════════════════════════════════════════════════════
    private function calculateDiscount(Promotion $promotion, Cart $cart, ?Customer $customer): float
    {
        $eligibleItems = $this->getEligibleItems($promotion, $cart);

        if ($eligibleItems->isEmpty()) {
            return 0;
        }

        return match (PromotionType::tryFrom($promotion->type)) {
            // ═══ الأنواع الحالية ═══
            PromotionType::PERCENTAGE_DISCOUNT  => $this->calcPercentage($promotion, $eligibleItems),
            PromotionType::FIXED_DISCOUNT       => $this->calcFixed($promotion, $eligibleItems),
            PromotionType::BUY_X_GET_Y          => $this->calcBOGO($promotion, $eligibleItems),
            PromotionType::FREE_SHIPPING        => $this->calcFreeShipping($promotion, $cart, $eligibleItems),
            PromotionType::BUNDLE_DISCOUNT      => $this->calcBundle($promotion, $cart, $eligibleItems),

            // ═══ ✅ الأنواع الجديدة ═══
            PromotionType::TIERED_DISCOUNT      => $this->calcTiered($promotion, $eligibleItems),
            PromotionType::SECOND_ITEM_DISCOUNT => $this->calcSecondItem($promotion, $eligibleItems),
            PromotionType::VOLUME_DISCOUNT      => $this->calcVolume($promotion, $eligibleItems),
            PromotionType::CROSS_SELL_DISCOUNT  => $this->calcCrossSell($promotion, $cart, $eligibleItems),
            PromotionType::CHEAPEST_FREE        => $this->calcCheapestFree($promotion, $eligibleItems),

            default => 0,
        };
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ الأنواع الحالية
    // ═══════════════════════════════════════════════════════════

    private function calcPercentage(Promotion $promotion, Collection $items): float
    {
        $subtotal = $items->sum('total_price');
        $discount = $subtotal * ((float) $promotion->discount_value / 100);

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round($discount, 2);
    }

    private function calcFixed(Promotion $promotion, Collection $items): float
    {
        $discount = (float) ($promotion->discount_value ?? 0);

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round(min($discount, $items->sum('total_price')), 2);
    }

    private function calcBOGO(Promotion $promotion, Collection $items): float
    {
        $totalQty = (int) $items->sum('quantity');
        $buyQty   = (int) ($promotion->buy_quantity ?? 1);
        $getQty   = (int) ($promotion->get_quantity ?? 1);
        $setSize  = $buyQty + $getQty;

        if ($setSize <= 0) return 0;

        $sets = intdiv($totalQty, $setSize);
        if ($sets < 1) return 0;

        $freeCount = $sets * $getQty;
        $sorted    = $items->sortBy('unit_price');
        $discount  = 0;

        foreach ($sorted as $item) {
            if ($freeCount <= 0) break;
            $take = min($item->quantity, $freeCount);
            $discount += $item->unit_price * $take;
            $freeCount -= $take;
        }

        return round($discount, 2);
    }

    private function calcFreeShipping(Promotion $promotion, Cart $cart, Collection $eligibleItems): float
    {
        // ✅ الشحن المجاني يطبق فقط على الفرع المؤهل
        $eligibleBranchIds = $eligibleItems->pluck('branch_id')->unique();

        $totalFreeShipping = 0;

        foreach ($cart->shippingEstimates ?? [] as $estimate) {
            if ($eligibleBranchIds->contains($estimate->branch_id)) {
                $totalFreeShipping += (float) $estimate->shipping_cost;
            }
        }

        return round($totalFreeShipping, 2);
    }

    private function calcBundle(Promotion $promotion, Cart $cart, Collection $eligibleItems): float
    {
        // ✅ BUNDLE = يجب أن تكون كل المنتجات المطلوبة موجودة
        $requiredProducts = $promotion->rules
            ->where('rule_type', PromotionRuleType::INCLUDE_PRODUCTS->value)
            ->pluck('rule_value')
            ->flatten()
            ->unique();

        if ($requiredProducts->isEmpty()) {
            return 0;
        }

        $cartProductIds = $cart->items->pluck('product_id')->unique();
        $hasAll = $requiredProducts->every(fn($id) => $cartProductIds->contains($id));

        if (!$hasAll) {
            return 0;
        }

        // ✅ خصم ثابت
        $discount = (float) ($promotion->discount_value ?? 0);

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round(min($discount, $eligibleItems->sum('total_price')), 2);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ الأنواع الجديدة
    // ═══════════════════════════════════════════════════════════

    /**
     * ✅ خصم متدرج: النسبة تتغير حسب مجموع السلة
     *
     * tiers = [
     *   ['min_amount' => 100, 'max_amount' => 500, 'rate' => 5],
     *   ['min_amount' => 500, 'max_amount' => 1000, 'rate' => 10],
     *   ['min_amount' => 1000, 'rate' => 15],
     * ]
     */
    private function calcTiered(Promotion $promotion, Collection $items): float
    {
        $subtotal = $items->sum('total_price');

        $tiers = $promotion->rules
            ->where('rule_type', 'tiers')  // أو من settings
            ->first()?->rule_value ?? [];

        // ✅ دعم tiers من settings أيضاً
        if (empty($tiers)) {
            $tiers = $promotion->settings['tiers'] ?? [];
        }

        if (empty($tiers)) {
            return 0;
        }

        // ✅ الترتيب تصاعدياً
        $tiers = collect($tiers)->sortBy('min_amount');

        foreach ($tiers as $tier) {
            $min = (float) ($tier['min_amount'] ?? 0);
            $max = isset($tier['max_amount']) ? (float) $tier['max_amount'] : PHP_FLOAT_MAX;

            if ($subtotal >= $min && $subtotal <= $max) {
                $discount = $subtotal * ((float) ($tier['rate'] ?? 0) / 100);

                if ($promotion->max_discount_amount) {
                    $discount = min($discount, (float) $promotion->max_discount_amount);
                }

                return round($discount, 2);
            }
        }

        return 0;
    }

    /**
     * ✅ خصم على القطعة الثانية: اشترِ 2، الثانية بـ X%
     *
     * مثال: اشترِ 2 iPhone، الثاني بـ 50%
     * get_discount_percent = 50
     */
    private function calcSecondItem(Promotion $promotion, Collection $items): float
    {
        $discountPercent = (float) ($promotion->get_discount_percent ?? 0);

        if ($discountPercent <= 0) {
            return 0;
        }

        $discount = 0;

        foreach ($items as $item) {
            // ✅ كل قطعتين: الثانية مخفّضة
            $pairsCount = intdiv($item->quantity, 2);

            if ($pairsCount > 0) {
                $discount += $item->unit_price * $pairsCount * ($discountPercent / 100);
            }
        }

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round($discount, 2);
    }

    /**
     * ✅ خصم على الكمية: اشترِ N+ واحصل على X%
     */
    private function calcVolume(Promotion $promotion, Collection $items): float
    {
        $totalQty  = (int) $items->sum('quantity');
        $minQty    = (int) ($promotion->min_quantity ?? 0);

        if ($minQty > 0 && $totalQty < $minQty) {
            return 0;
        }

        $discountPercent = (float) ($promotion->discount_value ?? 0);

        if ($discountPercent <= 0) {
            return 0;
        }

        $subtotal = $items->sum('total_price');
        $discount = $subtotal * ($discountPercent / 100);

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round($discount, 2);
    }

    /**
     * ✅ خصم البيع المتقاطع:
     *    إذا اشترى العميل X، تُخفَّض Y بنسبة
     */
    private function calcCrossSell(Promotion $promotion, Cart $cart, Collection $eligibleItems): float
    {
        // ✅ المنتجات المطلوبة (يجب شراؤها)
        $requiredProducts = $promotion->rules
            ->where('rule_type', PromotionRuleType::REQUIRED_PRODUCTS->value)
            ->pluck('rule_value')
            ->flatten()
            ->unique()
            ->all();

        // ✅ المنتجات المخفّضة
        $discountedProducts = $promotion->rules
            ->where('rule_type', PromotionRuleType::DISCOUNTED_PRODUCTS->value)
            ->pluck('rule_value')
            ->flatten()
            ->unique()
            ->all();

        if (empty($requiredProducts) || empty($discountedProducts)) {
            return 0;
        }

        // ✅ 1) هل السلة تحتوي كل المنتجات المطلوبة؟
        $cartProductIds = $cart->items->pluck('product_id')->unique();
        $hasAllRequired = collect($requiredProducts)->every(fn($id) => $cartProductIds->contains($id));

        if (!$hasAllRequired) {
            return 0;
        }

        // ✅ 2) احسب الخصم على المنتجات المخفّضة فقط
        $itemsToDiscount = $eligibleItems->whereIn('product_id', $discountedProducts);

        if ($itemsToDiscount->isEmpty()) {
            return 0;
        }

        $discountPercent = (float) ($promotion->discount_value ?? 0);
        $discount = $itemsToDiscount->sum('total_price') * ($discountPercent / 100);

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round($discount, 2);
    }

    /**
     * ✅ أرخص قطعة مجاناً
     *
     * مثال: اشترِ 3، الأرخص مجاناً
     */
    private function calcCheapestFree(Promotion $promotion, Collection $items): float
    {
        $buyQty  = (int) ($promotion->buy_quantity ?? 3);
        $totalQty = (int) $items->sum('quantity');

        if ($totalQty < $buyQty) {
            return 0;
        }

        // ✅ عدد المجموعات
        $sets = intdiv($totalQty, $buyQty);
        if ($sets < 1) return 0;

        // ✅ ترتيب تصاعدياً بالسعر
        $sorted = $items->sortBy('unit_price');

        $freeCount = $sets;
        $discount  = 0;

        foreach ($sorted as $item) {
            if ($freeCount <= 0) break;
            $take = min($item->quantity, $freeCount);
            $discount += $item->unit_price * $take;
            $freeCount -= $take;
        }

        if ($promotion->max_discount_amount) {
            $discount = min($discount, (float) $promotion->max_discount_amount);
        }

        return round($discount, 2);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ تسجيل الاستخدام (مع Idempotency قوية)
    // ═══════════════════════════════════════════════════════════
    public function recordUsage(
        Promotion $promotion,
        Cart $cart,
        int $orderId,
        float $discount,
        ?Customer $customer
    ): void {
        DB::transaction(function () use ($promotion, $cart, $orderId, $discount, $customer) {

            // ✅ قفل السجل
            $promotion = Promotion::lockForUpdate()->find($promotion->id);

            $usage = PromotionUsage::firstOrCreate(
                [
                    'promotion_id' => $promotion->id,
                    'order_id'     => $orderId,
                    'customer_id'  => $customer?->id,
                ],
                [
                    'discount_amount'    => round($discount, 2),
                    'order_total_before' => round((float) $cart->subtotal, 2),
                    'order_total_after'  => round((float) $cart->subtotal - $discount, 2),
                    'ip_address'         => request()?->ip(),
                    'used_at'            => now(),
                ]
            );

            if (!$usage->wasRecentlyCreated) {
                return; // ⏭️ مُسجَّل مسبقاً
            }

            // ✅ تحديث العدادات
            $promotion->increment('used_count');
            $promotion->increment('total_discount_granted', round($discount, 2));
            $promotion->increment('total_orders');

            // ✅ تسجيل استخدام الكوبون
            if ($promotion->code) {
                GeneratedCoupon::where('promotion_id', $promotion->id)
                    ->where('code', $promotion->code)
                    ->where('is_used', false)
                    ->update([
                        'is_used'   => true,
                        'used_by'   => $customer?->id,
                        'used_at'   => now(),
                        'order_id'  => $orderId,
                    ]);
            }

            // ✅ مسح الكاش (المفتاح الصحيح!)
            Cache::forget('active_promotion_ids');
        });
    }
}