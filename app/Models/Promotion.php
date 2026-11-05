<?php

namespace App\Models;

use App\Enums\PromotionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promotion extends Model
{
    use SoftDeletes;

    // ═══════════════════════════════════════════════════════════
    // ✅ الحقول القابلة للتعبئة
    // ═══════════════════════════════════════════════════════════
    protected $fillable = [
        // ═══ الأساسي ═══
        'type',
        'name',
        'description',
        'code',

        // ═══ التطبيق التلقائي ═══
        'is_auto_apply',
        'auto_apply_order',

        // ═══ الخصم ═══
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'buy_quantity',
        'get_quantity',
        'get_discount_percent',

        // ═══ الحدود ═══
        'min_order_amount',
        'max_order_amount',
        'min_items_quantity',
        'min_quantity',
        'max_quantity',

        // ═══ الاستخدام ═══
        'usage_limit_total',
        'usage_limit_per_customer',
        'max_uses_per_order',
        'max_uses_per_product',
        'used_count',

        // ═══ العلاقات ═══
        'branch_id',
        'created_by',

        // ═══ الفترة ═══
        'starts_at',
        'expires_at',
        'is_active',

        // ═══ التحكم ═══
        'stackable',
        'exclusive',
        'priority',

        // ═══ الإعدادات المتقدمة ═══
        'settings',

        // ═══ العدادات ═══
        'total_discount_granted',
        'total_orders',

        // ═══ النطاق (Hybrid Scope) ═══
        'scope_type',
        'scope_ids', 'is_manually_disabled',
        
        // ✅ تم إصلاح المسافة الزائدة
    ];

    // ═══════════════════════════════════════════════════════════
    // ✅ التحويلات (Casts) — تعريف واحد فقط
    // ═══════════════════════════════════════════════════════════
    protected $casts = [
        // ═══ Boolean ═══
        'is_auto_apply'            => 'boolean',
        'is_active'                => 'boolean',
        'stackable'                => 'boolean',
        'exclusive'                => 'boolean',

        // ═══ Decimal ═══
        'discount_value'           => 'decimal:2',
        'max_discount_amount'      => 'decimal:2',
        'min_order_amount'         => 'decimal:2',
        'max_order_amount'         => 'decimal:2',
        'get_discount_percent'     => 'decimal:2',
        'total_discount_granted'   => 'decimal:2',

        // ═══ Integer ═══
        'buy_quantity'             => 'integer',
        'get_quantity'             => 'integer',
        'min_items_quantity'       => 'integer',
        'min_quantity'             => 'integer',
        'max_quantity'             => 'integer',
        'usage_limit_total'        => 'integer',
        'usage_limit_per_customer' => 'integer',
        'max_uses_per_order'       => 'integer',
        'max_uses_per_product'     => 'integer',
        'used_count'               => 'integer',
        'total_orders'             => 'integer',
        'priority'                 => 'integer',
        'auto_apply_order'         => 'integer',

        // ═══ Datetime ═══
        'starts_at'                => 'datetime',
        'expires_at'               => 'datetime',
        'deleted_at'               => 'datetime',

        // ═══ JSON (مهم جداً لحفظ المصفوفات) ═══
        'settings'                 => 'array',
        'scope_ids'                => 'array', 
        'is_manually_disabled' => 'boolean',
        // ✅ ضروري لحفظ مصفوفة المنتجات/التصنيفات
    ];

    // ═══════════════════════════════════════════════════════════
    // ✅ العلاقات
    // ═══════════════════════════════════════════════════════════
    public function rules(): HasMany
    {
        return $this->hasMany(PromotionRule::class);
    }

    public function usage(): HasMany
    {
        return $this->hasMany(PromotionUsage::class);
    }

    public function generatedCoupons(): HasMany
    {
        return $this->hasMany(GeneratedCoupon::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Scopes الأساسية
    // ═══════════════════════════════════════════════════════════

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }

    public function scopeAutoApply($query)
    {
        return $query->where('is_auto_apply', true)
            ->orderBy('auto_apply_order')
            ->orderByDesc('priority');
    }

    public function scopeAvailable($query)
    {
        return $query->active()
            ->where(function ($q) {
                $q->whereNull('usage_limit_total')
                  ->orWhereColumn('used_count', '<', 'usage_limit_total');
            });
    }

    public function scopePlatformWide($query)
    {
        return $query->whereNull('branch_id');
    }

    public function scopeForBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeWithCoupon($query)
    {
        return $query->whereNotNull('code');
    }

    public function scopeWithoutCoupon($query)
    {
        return $query->whereNull('code');
    }

    public function scopeOrdered($query)
    {
        return $query->orderByDesc('priority')->latest();
    }

    public function scopeExclusive($query)
    {
        return $query->where('exclusive', true);
    }

    public function scopeStackable($query)
    {
        return $query->where('stackable', true);
    }

    public function scopeWithScope($query, string $scopeType)
    {
        return $query->where('scope_type', $scopeType);
    }

    /**
     * ✅ عروض الفرع + المنصة (المطبقة على الفرع)
     */
    public function scopeApplicableForBranch($query, int $branchId)
    {
        return $query->where(function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
              ->orWhere(function ($sub) {
                  $sub->whereNull('branch_id')
                      ->where('scope_type', 'platform');
              });
        });
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Accessors
    // ═══════════════════════════════════════════════════════════

    public function getTypeLabelAttribute(): string
    {
        return PromotionType::tryFrom($this->type)?->label() ?? $this->type;
    }

    public function getIsValidAttribute(): bool
    {
        if (!$this->is_active) return false;
        if ($this->starts_at && $this->starts_at->isFuture()) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;

        return true;
    }

    public function getIsExhaustedAttribute(): bool
    {
        return $this->usage_limit_total
            && $this->used_count >= $this->usage_limit_total;
    }

    public function getRemainingUsesAttribute(): ?int
    {
        if (!$this->usage_limit_total) return null;
        return max(0, $this->usage_limit_total - $this->used_count);
    }

    public function getUsagePercentageAttribute(): float
    {
        if (!$this->usage_limit_total || $this->usage_limit_total <= 0) {
            return 0.0;
        }

        return round(($this->used_count / $this->usage_limit_total) * 100, 2);
    }

    public function getAverageDiscountAttribute(): float
    {
        if ($this->total_orders <= 0) return 0.0;

        return round($this->total_discount_granted / $this->total_orders, 2);
    }

    public function getIsBranchPromotionAttribute(): bool
    {
        return $this->branch_id !== null;
    }

    public function getIsPlatformPromotionAttribute(): bool
    {
        return $this->branch_id === null;
    }

    public function getScopeLabelAttribute(): string
    {
        return $this->branch_id
            ? "فرع: " . ($this->branch?->store?->name ?? $this->branch?->user?->full_name ?? '—')
            : "المنصة (شامل)";
    }

    /**
     * ✅ Label وصفي للنطاق (Hybrid)
     */
    public function getScopeDescriptionAttribute(): string
    {
        return match ($this->scope_type) {
            'platform' => '🌐 كل المنصة',
            'branch'   => '🏪 كل منتجاتي',
            'category' => '📂 ' . count($this->scope_ids ?? []) . ' تصنيف',
            'brand'    => '🏷️ ' . count($this->scope_ids ?? []) . ' ماركة',
            'products' => '📦 ' . count($this->scope_ids ?? []) . ' منتج',
            'rules'    => '⚙️ قواعد متقدمة',
            default    => '—',
        };
    }

    /**
     * ✅ هل هو نطاق بسيط؟
     */
    public function getHasSimpleScopeAttribute(): bool
    {
        return in_array($this->scope_type, ['platform', 'branch']);
    }

    /**
     * ✅ هل يستخدم scope صريح؟
     */
    public function getUsesExplicitScopeAttribute(): bool
    {
        return in_array($this->scope_type, ['category', 'brand', 'products']);
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ Helper Methods
    // ═══════════════════════════════════════════════════════════

    public function appliesToBranch(?int $branchId): bool
    {
        // ✅ عرض المنصة ينطبق على الكل
        if ($this->branch_id === null) return true;

        // ✅ عرض فرع → فقط فرعه
        return $this->branch_id === $branchId;
    }

    /**
     * ✅ هل يعمل العرض على منتج معين؟
     */
    public function appliesToProduct(Product $product): bool
    {
        // 1) Branch check (الأساس)
        if ($this->branch_id && $this->branch_id !== $product->branch_id) {
            return false;
        }

        // 2) Scope check
        return match ($this->scope_type) {
            'platform', 'branch', 'rules' => true,
            'category' => in_array($product->category_id, $this->scope_ids ?? []),
            'brand'    => in_array($product->brand_id, $this->scope_ids ?? []),
            'products' => in_array($product->id, $this->scope_ids ?? []),
            default    => true,
        };
    }

    public function canStackWith(self $other): bool
    {
        if ($this->exclusive || $other->exclusive) return false;

        return $this->stackable && $other->stackable;
    }

    public function getTierForAmount(float $amount): ?array
    {
        $tiers = $this->settings['tiers'] ?? [];

        if (empty($tiers)) return null;

        $tiers = collect($tiers)->sortBy('min_amount');

        foreach ($tiers as $tier) {
            $min = (float) ($tier['min_amount'] ?? 0);
            $max = isset($tier['max_amount']) ? (float) $tier['max_amount'] : PHP_FLOAT_MAX;

            if ($amount >= $min && $amount <= $max) {
                return $tier;
            }
        }

        return null;
    }

    public function recordUse(float $discountAmount): void
    {
        $this->increment('used_count');
        $this->increment('total_discount_granted', $discountAmount);
        $this->increment('total_orders');
    }

    public function hasBeenUsedBy(int $customerId): bool
    {
        return $this->usage()->where('customer_id', $customerId)->exists();
    }

    public function usageCountForCustomer(int $customerId): int
    {
        return $this->usage()->where('customer_id', $customerId)->count();
    }
    /**
 * ✅ مسح كاش العروض تلقائياً عند أي تعديل
 */
protected static function booted()
{
    $clearCache = function ($promotion) {
        \Illuminate\Support\Facades\Cache::forget('active_promotion_ids');
    };

    static::saved($clearCache);
    static::deleted($clearCache);
    static::restored($clearCache);
}
}