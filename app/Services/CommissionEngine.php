<?php

namespace App\Services;

use App\Models\CommissionStructure;
use App\Models\CommissionTransaction;
use App\Models\SubOrder;
use App\Models\BranchEarning;
use App\Models\Wallet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class CommissionEngine
{
    /**
     * أولوية نطاقات العمولة.
     * كلما زاد الرقم زادت الأولوية.
     */
    protected array $scopePriority = [
        'platform' => 1,
        'category' => 2,
        'branch' => 3,
        'product' => 4,
    ];

    /**
     * حساب العمولة لطلب فرعي وتنفيذ جميع الإجراءات المالية.
     */
   public function process(SubOrder $subOrder): array
{
    return DB::transaction(function () use ($subOrder) {
        // التأكد من عدم وجود معالجة سابقة لنفس الطلب الفرعي
        $existingTx = CommissionTransaction::where('sub_order_id', $subOrder->id)->first();

        if ($existingTx) {
            // تمت المعالجة من قبل، نعيد الحساب المحفوظ فقط
            return [
                'structure' => $existingTx->structure,
                'base_amount' => $existingTx->order_subtotal,
                'rate' => $existingTx->commission_rate,
                'commission_amount' => $existingTx->commission_amount,
                'branch_earning' => $subOrder->branch_earning,
            ];
        }

        // 1. حساب العمولة
        $calculation = $this->calculate($subOrder);

        // 2. تسجيل حركة العمولة
        $commissionTx = $this->recordCommissionTransaction($subOrder, $calculation);

        // 3. تحديث الطلب الفرعي
        $subOrder->update([
            'commission_rate' => $calculation['rate'],
            'commission_amount' => $calculation['commission_amount'],
            'branch_earning' => $calculation['branch_earning'],
        ]);

        // 4. إنشاء أرباح معلقة وإيداعها
        $this->createBranchEarning($subOrder, $calculation);

        return $calculation;
    });
}

    /**
     * حساب العمولة المستحقة على طلب فرعي.
     */
  public function calculate(SubOrder $subOrder): array
{
    // أساس الحساب: سعر البيع بعد الخصم، قبل الضريبة
    $baseAmount = max(0, $subOrder->subtotal - $subOrder->discount_total);

    // تحديد هيكل العمولة المناسب
    $structure = $this->resolveStructure($subOrder);

    // حساب مبلغ العمولة
    $commissionAmount = $this->calculateAmount($baseAmount, $structure);

    // تقريب العمولة (لا يمكن أن تتجاوز الأساس)
    $commissionAmount = min(round($commissionAmount, 2), $baseAmount);

    // صافي أرباح الفرع
    $branchEarning = $subOrder->grand_total - $commissionAmount;

    // إذا كانت الخطة تخفض العمولة
    $commissionDiscount = $this->getCommissionDiscount($subOrder->branch_id);
    if ($commissionDiscount > 0) {
        $discountAmount = $commissionAmount * ($commissionDiscount / 100);
        $commissionAmount -= $discountAmount;
        $branchEarning += $discountAmount;
    }

    $commissionAmount = max(0, round($commissionAmount, 2));

    // ✅ حساب التكلفة الإجمالية للمنتجات
    $totalCost = 0;
    foreach ($subOrder->items as $item) {
        $costPrice = $item->product->cost_price ?? 0;
        $totalCost += $costPrice * $item->quantity;
    }

    // ✅ الربح الحقيقي بعد التكلفة
    $profitAfterCost = $branchEarning - $totalCost;

    return [
        'structure' => $structure,
        'base_amount' => $baseAmount,
        'rate' => $structure->percentage_rate ?? 0,
        'commission_amount' => $commissionAmount,
        'branch_earning' => round($branchEarning, 2),
        'total_cost' => round($totalCost, 2),
        'profit_after_cost' => round($profitAfterCost, 2),
    ];
}

    /**
     * تحديد هيكل العمولة المناسب حسب الأولوية.
     */
public function resolveStructure(SubOrder $subOrder): CommissionStructure
{
    $structures = CommissionStructure::where('is_active', true)
        ->where(function ($q) {
            $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
        })
        ->orderBy('priority', 'desc')
        ->get();

    // ✅ فلترة: نطاق + صلاحية القيم
    $applicable = $structures->filter(function ($structure) use ($subOrder) {
        $scopeMatches = match ($structure->scope_type) {
             'platform' => true,
            'category' => $this->matchesCategory($structure, $subOrder),
            'branch'   => $structure->scope_id === $subOrder->branch_id,
            'product'  => $this->matchesProduct($structure, $subOrder),
            default    => false,
        };

        if (!$scopeMatches) return false;

        // ✅ رفض الهياكل الفارغة
        return $this->isStructureValid($structure);
    });

    $best = $applicable->sortByDesc(function ($structure) {
        return ($this->scopePriority[$structure->scope_type] ?? 0) * 1000
            + $structure->priority;
    })->first();

    return $best ?? $this->getDefaultPlatformCommission();
}

/**
 * ✅ هل الهيكل صالح لحساب عمولة؟
 */
/**
 * ✅ هل الهيكل صالح لحساب عمولة حقيقية؟
 */
protected function isStructureValid(CommissionStructure $structure): bool
{
    return match ($structure->type) {
        'percentage' => ($structure->percentage_rate ?? 0) > 0,

        'fixed' => ($structure->fixed_amount ?? 0) > 0,

        'mixed' => ($structure->percentage_rate ?? 0) > 0
                || ($structure->fixed_amount ?? 0) > 0,

        'tiered' => $this->hasValidTiers($structure->tiers),

        default => false,
    };
}

/**
 * ✅ تحقق دقيق من صلاحية الـ tiers
 */
protected function hasValidTiers(?array $tiers): bool
{
    if (!is_array($tiers) || empty($tiers)) {
        return false;
    }

    foreach ($tiers as $tier) {
        if (!is_array($tier)) continue;

        $rate = $tier['rate'] ?? null;
        $min  = $tier['min_amount'] ?? null;

        // ✅ يجب أن يكون هناك rate صالح
        if ($rate !== null && is_numeric($rate) && (float) $rate > 0) {
            return true;
        }
    }

    return false;
}

/**
 * ✅ هل الهيكل صالح لحساب عمولة حقيقية؟
 */

    /**
     * عكس عمولة عند الإرجاع الكلي أو الجزئي.
     */
   /**
 * ✅ عكس عمولة عند الإرجاع الكلي أو الجزئي — مُصحّح
 */
/**
 * ✅ عكس عمولة وأرباح طلب فرعي عند الإلغاء/الإرجاع
 */
/**
 * ✅ عكس عمولة وأرباح عند الإلغاء أو الإرجاع
 */
/**
 * ✅ عكس عمولة وأرباح عند الإلغاء أو الإرجاع
 *
 * ⚠️ مهم: لا تُغيّر status قبل استدعاء WalletService::reverseEarnings
 */
/**
 * ✅ عكس عمولة وأرباح عند الإلغاء أو الإرجاع
 *
 * ⚠️ مهم:
 * - CommissionAmount ≠ EarningAmount
 * - العمولة = ما تأخذه المنصة
 * - الأرباح = ما يحصل عليه الفرع (يُعكَس من محفظته)
 */
/**
 * ✅ عكس العمولة والأرباح عند الإلغاء/الإرجاع
 *
 * المنطق:
 * 1) فحص Idempotency
 * 2) عكس العمولة: من المنصة → الفرع (WalletService::revertCommissionFromPlatform)
 * 3) عكس Earning: من pending/available → صفر (WalletService::reverseEarnings)
 * 4) تحديث حالات السجلات
 *
 * @param SubOrder $subOrder
 * @param float|null $amount
 */
public function reverse(SubOrder $subOrder, ?float $amount = null): void
{
    \Illuminate\Support\Facades\Log::warning("🔄 [CommissionEngine] reverse() CALLED", [
        'sub_order_id' => $subOrder->id,
        'amount'       => $amount,
    ]);

    DB::transaction(function () use ($subOrder, $amount) {

        // ═══════════════════════════════════════════════════════
        // 1) جلب السجلات
        // ═══════════════════════════════════════════════════════
        $commissionTx = CommissionTransaction::where('sub_order_id', $subOrder->id)
            ->where('status', 'collected')
            ->first();

        $earning = BranchEarning::where('sub_order_id', $subOrder->id)->first();

        if (!$commissionTx && !$earning) {
            \Illuminate\Support\Facades\Log::info("[CommissionEngine] No records to reverse", [
                'sub_order_id' => $subOrder->id,
            ]);
            return;
        }

        if ($earning && $earning->status === 'reversed' && $earning->commission_reversed) {
            \Illuminate\Support\Facades\Log::info("[CommissionEngine] Already fully reversed", [
                'sub_order_id' => $subOrder->id,
            ]);
            return;
        }

        // ═══════════════════════════════════════════════════════
        // 2) عكس العمولة: من المنصة → الفرع
        // ═══════════════════════════════════════════════════════
        if ($earning && !$earning->commission_reversed) {
            try {
                app(\App\Services\WalletService::class)
                    ->revertCommissionFromPlatform($earning);

                \Illuminate\Support\Facades\Log::warning("✅ [CommissionEngine] Commission reverted");
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("❌ [CommissionEngine] revertCommission failed", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // لا نرمي — نكمل عكس Earning
            }
        }

        // ═══════════════════════════════════════════════════════
        // 3) عكس Earning
        // ═══════════════════════════════════════════════════════
        if ($earning && $earning->status !== 'reversed') {

            $reversalAmount = $amount ?? (float) $earning->earning_amount;

            if ($reversalAmount > 0) {
                try {
                    app(\App\Services\WalletService::class)
                        ->reverseBranchEarning($earning, $reversalAmount);

                    \Illuminate\Support\Facades\Log::warning("✅ [CommissionEngine] Earning reversed");
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("❌ [CommissionEngine] reverseEarning failed", [
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                // لا يوجد مبلغ → فقط علّم
                $earning->update([
                    'status'       => 'reversed',
                    'reversed_at'  => now(),
                ]);
            }
        }

        // ═══════════════════════════════════════════════════════
        // 4) تحديث CommissionTransaction
        // ═══════════════════════════════════════════════════════
        if ($commissionTx) {
            $commissionTx->update([
                'status'          => 'reversed',
                'reversed_at'     => now(),
                'reversal_amount' => $commissionTx->commission_amount,
            ]);

            \Illuminate\Support\Facades\Log::warning("✅ [CommissionEngine] CT reversed");
        }

        \Illuminate\Support\Facades\Log::warning("🎉 [CommissionEngine] reverse() COMPLETE", [
            'sub_order_id' => $subOrder->id,
        ]);
    });
}

    /**
     * حساب مبلغ العمولة حسب نوع الهيكل.
     */
protected function calculateAmount(float $baseAmount, CommissionStructure $structure): float
{
    // ✅ fallback إذا كان الهيكل غير صالح
    if (!$this->isStructureValid($structure)) {
        Log::warning("⚠️ هيكل غير صالح — fallback 10%", [
            'structure_id' => $structure->id,
            'type'         => $structure->type,
        ]);
        return round($baseAmount * 0.10, 2);
    }

    return match ($structure->type) {
        'percentage' => round($baseAmount * ($structure->percentage_rate / 100), 2),
        'fixed'      => round($structure->fixed_amount ?? 0, 2),
        'mixed'      => round(
            ($baseAmount * (($structure->percentage_rate ?? 0) / 100))
            + ($structure->fixed_amount ?? 0), 2
        ),
        'tiered'     => $this->calculateTiered($baseAmount, $structure->tiers ?? []),
        default      => round($baseAmount * 0.10, 2),
    };
}
    /**
     * حساب العمولة المتدرجة.
     */
protected function calculateTiered(float $amount, array $tiers): float
{
    // ✅ تحقق من الصلاحية
    if (!$this->hasValidTiers($tiers)) {
        Log::warning("⚠️ tiered بدون tiers صالحة — fallback 10%", [
            'tiers' => $tiers,
        ]);
        return round($amount * 0.10, 2);
    }

    // ✅ اجمع الـ tiers الصالحة
    $validTiers = collect($tiers)->filter(function ($tier) {
        return is_array($tier)
            && isset($tier['rate'])
            && is_numeric($tier['rate'])
            && (float) $tier['rate'] > 0;
    })->sortBy('min_amount');

    foreach ($validTiers as $tier) {
        $min = (float) ($tier['min_amount'] ?? 0);
        $max = isset($tier['max_amount']) && $tier['max_amount'] !== null
            ? (float) $tier['max_amount']
            : PHP_FLOAT_MAX;
        $rate = (float) $tier['rate'];

        if ($amount >= $min && $amount <= $max) {
            return round($amount * ($rate / 100), 2);
        }
    }

    // ✅ fallback: آخر tier صالح
    $lastTier = $validTiers->last();
    if ($lastTier) {
        return round($amount * ((float) $lastTier['rate'] / 100), 2);
    }

    return round($amount * 0.10, 2);
}
    /**
     * الحصول على الهياكل النشطة (مع كاش).
     */
 protected function getActiveStructures(): Collection
{
    // جلب مباشر من قاعدة البيانات بدون كاش
    return CommissionStructure::where('is_active', true)
        ->where(function ($q) {
            $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
        })
        ->orderBy('priority', 'desc')
        ->get();
}

    /**
     * التحقق من تطابق هيكل عمولة مع تصنيف المنتجات في الطلب.
     */
    protected function matchesCategory(CommissionStructure $structure, SubOrder $subOrder): bool
    {
        if (!$structure->scope_id) {
            return false;
        }

        return $subOrder->items->contains(function ($item) use ($structure) {
            return $item->product && $item->product->category_id === $structure->scope_id;
        });
    }

    /**
     * التحقق من تطابق هيكل عمولة مع منتجات الطلب.
     */
    protected function matchesProduct(CommissionStructure $structure, SubOrder $subOrder): bool
    {
        if (!$structure->scope_id) {
            return false;
        }

        return $subOrder->items->contains(function ($item) use ($structure) {
            return $item->product_id === $structure->scope_id;
        });
    }

    /**
     * الحصول على العمولة الافتراضية العامة للمنصة.
     */
protected function getDefaultPlatformCommission(): CommissionStructure
{
    // ابحث عن platform صالح
    $default = CommissionStructure::where('scope_type', 'platform')
        ->where('is_active', true)
        ->where('type', 'percentage')
        ->where('percentage_rate', '>', 0)
        ->orderByDesc('priority')
        ->first();

    if ($default) {
        return $default;
    }

    // fallback: 10%
    return CommissionStructure::create([
        'scope_type' => 'platform',
        'scope_id' => null,
        'name' => 'العمولة الافتراضية',
        'type' => 'percentage',
        'percentage_rate' => 10.00,
        'priority' => 0,
        'is_active' => true,
    ]);
}

    /**
     * الحصول على خصم العمولة من باقة الفرع (إن وجد).
     */
    protected function getCommissionDiscount(int $branchId): float
    {
        $subscription = \App\Models\BranchSubscription::where('branch_id', $branchId)
            ->where('status', 'active')
            ->with('plan')
            ->first();

        return $subscription?->plan?->commission_discount ?? 0;
    }

    /**
     * تسجيل حركة عمولة.
     */
    protected function recordCommissionTransaction(SubOrder $subOrder, array $calculation): CommissionTransaction
    {
        return CommissionTransaction::firstOrCreate(
            ['sub_order_id' => $subOrder->id],
            [
                'branch_id' => $subOrder->branch_id,
                'commission_structure_id' => $calculation['structure']->id ?? null,
                'commission_type' => $calculation['structure']->type ?? 'percentage',
                'commission_rate' => $calculation['rate'],
                'commission_amount' => $calculation['commission_amount'],
                'order_subtotal' => $calculation['base_amount'],
                'order_discount' => $subOrder->discount_total,
                'taxable_amount' => $subOrder->tax_total,
                'status' => 'collected',
                'collected_at' => now(),
            ]
        );
    }

    /**
     * إنشاء أرباح معلقة للفرع.
     */
/**
 * ✅ إنشاء أرباح معلقة للفرع — مع دعم البطاقة
 *
 * الشرط المُضاف:
 *  - البطاقة (card/moyasar/hyperpay/tap/paytabs)
 *      → يُسجَّل Earning فقط + Earning للمنصة
 *      → لا يُلمَس أي محفظة
 *  - المحفظة / COD → المسار الكامل (كما هو)
 */
public function createBranchEarning(SubOrder $subOrder, array $calculation): BranchEarning
{
    $branch = $subOrder->branch;
    $wallet = $branch->user->wallet;

    if (!$wallet) {
        $wallet = app(\App\Services\WalletService::class)->createWallet($branch->user);
    }

    $isCod = ($subOrder->order->payment_method === 'cash_on_delivery');

    // ✅ الشرط الجديد: طرق الدفع بالبطاقة
    $isCardPayment = in_array($subOrder->order->payment_method, [
        'card', 'moyasar', 'hyperpay', 'tap', 'paytabs',
    ], true);

    $earning = BranchEarning::where('sub_order_id', $subOrder->id)->first();

    if (!$earning) {
        $earning = BranchEarning::create([
            'branch_id'         => $branch->id,
            'wallet_id'         => $wallet->id,
            'sub_order_id'      => $subOrder->id,
            'order_amount'      => $subOrder->grand_total,
            'commission_rate'   => $calculation['rate'],
            'commission_amount' => $calculation['commission_amount'],
            'shipping_cost'     => $subOrder->shipping_total,
            'earning_amount'    => $calculation['branch_earning'],
            'total_cost'        => $calculation['total_cost'],
            'profit_after_cost' => $calculation['profit_after_cost'],
            'status'            => 'pending',
            'is_cod'            => $isCod,
            'wallet_credited'   => false,
        ]);

        // ═══════════════════════════════════════════════════════
        // 🚫 البطاقة → تسجيل فقط، لا محافظ
        // ═══════════════════════════════════════════════════════
        if ($isCardPayment) {
            \Log::warning("💳 [CommissionEngine] بطاقة — عمولة فقط بدون محافظ", [
                'earning_id'        => $earning->id,
                'sub_order_id'      => $subOrder->id,
                'payment_method'    => $subOrder->order->payment_method,
                'commission_amount' => $calculation['commission_amount'],
                'branch_earning'    => $calculation['branch_earning'],
            ]);
            
        app(\App\Services\WalletService::class)
            ->transferCommissionToPlatform($earning, $calculation['commission_amount']);

            return $earning;
        }

        // ═══════════════════════════════════════════════════════
        // ✅ المحفظة / COD → المسار الكامل (كما هو)
        // ═══════════════════════════════════════════════════════
        app(\App\Services\WalletService::class)->creditBranchEarning($earning);

        app(\App\Services\WalletService::class)
            ->transferCommissionToPlatform($earning, $calculation['commission_amount']);
    }

    return $earning;
}
/**
 * ✅ عكس العمولة والأرباح بمبلغ نسبي (وليس كامل)
 *
 * @param SubOrder $subOrder
 * @param float $refundAmount المبلغ المُسترد
 */
public function reversePartial(SubOrder $subOrder, float $refundAmount): void
{
    if ($refundAmount <= 0) return;

    DB::transaction(function () use ($subOrder, $refundAmount) {

        $earning = BranchEarning::where('sub_order_id', $subOrder->id)->first();
        $commissionTx = CommissionTransaction::where('sub_order_id', $subOrder->id)
            ->where('status', 'collected')
            ->first();

        if (!$earning && !$commissionTx) return;

        // ✅ احسب النسبة
        $subOrderTotal = (float) $subOrder->grand_total;
        $ratio = $subOrderTotal > 0 ? min(1.0, $refundAmount / $subOrderTotal) : 1.0;

        $commissionToReverse = $commissionTx
            ? round($commissionTx->commission_amount * $ratio, 2)
            : 0;

        $earningToReverse = $earning
            ? round($earning->earning_amount * $ratio, 2)
            : 0;

        \Log::info("🔄 عكس جزئي", [
            'sub_order_id'         => $subOrder->id,
            'refund_amount'        => $refundAmount,
            'ratio'                => $ratio,
            'commission_reversed'  => $commissionToReverse,
            'earning_reversed'     => $earningToReverse,
        ]);

        // 1) عكس العمولة (من المنصة → الفرع)
        if ($commissionToReverse > 0 && $earning && !$earning->commission_reversed) {
            try {
                app(WalletService::class)->revertCommissionFromPlatform($earning);
            } catch (\Throwable $e) {
                \Log::error("فشل عكس العمولة: {$e->getMessage()}");
            }
        }

        // 2) عكس Earning من محفظة الفرع
        if ($earningToReverse > 0 && $earning && $earning->status !== 'reversed') {
            try {
                app(WalletService::class)->reverseBranchEarning($earning, $earningToReverse);
            } catch (\Throwable $e) {
                \Log::error("فشل عكس الأرباح: {$e->getMessage()}");
            }
        }

        // 3) تحديث سجلات Commission
        if ($commissionTx && $commissionToReverse > 0) {
            $isFullReversal = $commissionToReverse >= (float) $commissionTx->commission_amount;

            $commissionTx->update([
                'status'          => $isFullReversal ? 'reversed' : 'partially_reversed',
                'reversed_at'     => now(),
                'reversal_amount' => $commissionToReverse,
            ]);
        }
    });
}
/**
 * ✅ ضمان وجود BranchEarning (يُنشئه إذا مفقود)
 *
 * يُستخدم عند الحاجة لعكس/تحرير أرباح موجودة
 */
public function ensureBranchEarning(SubOrder $subOrder): ?BranchEarning
{
    // 1) هل موجود؟
    $earning = BranchEarning::where('sub_order_id', $subOrder->id)->first();
    if ($earning) return $earning;

    // 2) احصل على CT
    $ct = CommissionTransaction::where('sub_order_id', $subOrder->id)->first();
    if (!$ct) {
        Log::warning("[CommissionEngine] لا يوجد CT لإنشاء Earning", [
            'sub_order_id' => $subOrder->id,
        ]);
        return null;
    }

    // 3) احسب القيم المفقودة
    $subOrder->loadMissing('items.product');

    $totalCost = 0;
    foreach ($subOrder->items as $item) {
        $costPrice = $item->product->cost_price ?? 0;
        $totalCost += $costPrice * $item->quantity;
    }

    $branchEarning = (float) $subOrder->branch_earning;
    $profitAfterCost = $branchEarning - $totalCost;

    $calculation = [
        'structure'         => $ct->structure,
        'base_amount'       => $ct->order_subtotal,
        'rate'              => $ct->commission_rate,
        'commission_amount' => $ct->commission_amount,
        'branch_earning'    => $branchEarning,
        'total_cost'        => $totalCost,
        'profit_after_cost' => $profitAfterCost,
    ];

    // 4) أنشئ Earning
    return $this->createBranchEarning($subOrder, $calculation);
}

    /**
     * إيداع الأرباح في الرصيد المعلق للمحفظة.
     */

}