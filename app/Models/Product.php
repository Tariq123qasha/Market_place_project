<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
 use App\Models\OrderItem;
use Illuminate\Support\Str;
    use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'branch_id',
        'store_id',
        'name',
        'slug',
        'short_description',
        'description',
        'sku',
        'barcode',
        'price',
        'compare_at_price',
        'cost_price',
        'wholesale_price',
        'product_type',  'is_returnable',
        'has_variants',
        'tax_rate',
        'price_includes_tax',
        'unit',
        'weight',
        'length',
        'width',
        'height',
        'min_order_quantity',
        'max_order_quantity',
        'processing_days',
        'free_shipping',
        'category_id',
        'brand_id',
        'status',
        'rejection_reason',
        'is_featured',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'views_count',
        'sales_count',
        'average_rating',
        'total_reviews',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',    'is_returnable' => 'boolean',
        'cost_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'has_variants' => 'boolean',
        'price_includes_tax' => 'boolean',
        'free_shipping' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'weight' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'views_count' => 'integer',
        'sales_count' => 'integer',
        'average_rating' => 'decimal:2',
        'total_reviews' => 'integer',
    ];

  protected static function booted(): void
{
    static::creating(function (Product $product) {
        // ✅ UUID مرة واحدة
        if (empty($product->uuid)) {
            $product->uuid = (string) Str::uuid();
        }

        // ✅ Slug فريد يدعم العربية (الأفضل من Str::slug)
        if (empty($product->slug)) {
            $product->slug = $product->generateUniqueSlug($product->name);
        }

        // ✅ store_id بدون استعلام إضافي
        if (empty($product->store_id) && $product->branch_id) {
            $product->store_id = $product->branch?->store?->id;
        }
    });

    static::created(function (Product $product) {
        if ($product->branch) {
            $product->branch->increment('total_products');
        }
    });

    static::deleted(function (Product $product) {
        if ($product->branch && ! $product->isForceDeleting()) {
            $product->branch->decrement('total_products');
        }
    });
}
   
/**
 * ✅ تحديد العمود المستخدم في Route Model Binding.
 */
public function getRouteKeyName(): string
{
    return 'slug';
}

/**
 * ✅ حل الـ Route Binding بشكل آمن (يدعم العربية).
 */
public function resolveRouteBinding($value, $field = null)
{
    $field = $field ?? $this->getRouteKeyName();
    $value = urldecode($value);

    return $this->where($field, $value)->firstOrFail();
}

// داخل كلاس Product
public function orderItems(): HasMany
{
    return $this->hasMany(OrderItem::class);
}
// داخل class Product
public function ratingSummary(): HasOne
{
    return $this->hasOne(\App\Models\ProductRatingSummary::class);
}
public function reviews(): HasMany
{
    return $this->hasMany(Review::class);
}
    // ==================== العلاقات ====================

    public function branch(): BelongsTo
    {
        return $this->belongsTo(branch::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
 

public function featuredProduct(): HasOne
{
    return $this->hasOne(\App\Models\FeaturedProduct::class);
}

public function isFeatured(): bool
{
    // ✅ استخدم العلاقة المحمّلة إن كانت متوفرة
    if ($this->relationLoaded('featuredProduct')) {
        $fp = $this->featuredProduct;
        return $fp
            && $fp->is_active
            && $fp->starts_at <= now()
            && (! $fp->expires_at || $fp->expires_at >= now());
    }

    return $this->featuredProduct()
        ->where('is_active', true)
        ->where('starts_at', '<=', now())
        ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
        ->exists();
}
public function attributeValues(): HasMany
{
    return $this->hasMany(ProductAttributeValue::class);
}

public function attributes()
{
    return $this->belongsToMany(Attribute::class, 'product_attribute_values')
        ->withPivot('attribute_value_id', 'custom_value')
        ->withTimestamps();
}
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ProductVideo::class);
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ProductAuditLog::class);
    }

    // ==================== الدوال المساعدة ====================

    /**
 * ✅ صورة المنتج الرئيسية (مع fallback ذكي)
 */
public function getPrimaryImageUrlAttribute(): string
{
    $image = null;

    if ($this->relationLoaded('images')) {
        $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    } else {
        $image = $this->images()->where('is_primary', true)->first() ?? $this->images()->first();
    }

    if (! $image) {
        return 'https://placehold.co/600x600/F3F4F6/9CA3AF?text=No+Image';
    }

    foreach (['medium_url', 'large_url', 'original_url', 'thumbnail_url'] as $field) {
        $url = $image->{$field} ?? null;
        if (empty($url)) continue;

        return str_starts_with($url, 'http')
            ? $url
            : asset(ltrim($url, '/'));
    }

    return 'https://placehold.co/600x600/F3F4F6/9CA3AF?text=No+Image';
}

/**
 * ✅ صورة مصغّرة (للبطاقات)
 */
public function getThumbnailUrlAttribute(): string
{
    if ($this->relationLoaded('images')) {
        $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    } else {
        $image = $this->images()->where('is_primary', true)->first() ?? $this->images()->first();
    }

    if (!$image) {
        return 'https://placehold.co/400x400/F3F4F6/9CA3AF?text=No+Image';
    }

    foreach (['thumbnail_url', 'medium_url', 'original_url', 'large_url'] as $field) {
        $url = $image->{$field} ?? null;
        if (empty($url)) continue;

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        return asset(ltrim($url, '/'));
    }

    return 'https://placehold.co/400x400/F3F4F6/9CA3AF?text=No+Image';
}

   

    public function getDiscountPercentageAttribute(): ?int
    {
        if (!$this->compare_at_price || $this->compare_at_price <= $this->price) {
            return null;
        }
        return round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100);
    }
    public function inventory(): HasMany
{
    return $this->hasMany(Inventory::class);
}

    public function getFinalPriceAttribute(): float
    {
        return $this->price;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

  public function isInStock(): bool
{
    // ✅ استخدم العلاقة المحمّلة إن كانت متوفرة
    if ($this->relationLoaded('variants')) {
        return $this->variants
            ->where('is_active', true)
            ->where('quantity', '>', 0)
            ->isNotEmpty();
    }

    return $this->variants()
        ->where('is_active', true)
        ->where('quantity', '>', 0)
        ->exists();
}

    // ==================== Scopes ====================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeBybranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
/**
 * ✅ تنظيف وصف المنتج من HTML الخبيث
 */
public function getSafeDescriptionAttribute(): string
{
    if (empty($this->description)) {
        return '';
    }

    // السماح بوسوم HTML الآمنة فقط
    $allowedTags = '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><blockquote><span><div><table><thead><tbody><tr><td><th><hr>';

    $clean = strip_tags($this->description, $allowedTags);

    // إزالة event handlers الخطيرة (onclick, onerror, etc.)
    $clean = preg_replace('/\s(on\w+)\s*=\s*["\'][^"\']*["\']/i', '', $clean);

    // إزالة javascript: URLs
    $clean = preg_replace('/href\s*=\s*["\']javascript:[^"\']*["\']/i', 'href="#"', $clean);
    $clean = preg_replace('/src\s*=\s*["\']javascript:[^"\']*["\']/i', 'src=""', $clean);

    return $clean;
}
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('short_description', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('sku', 'like', "%{$search}%");
        });
    }
    /**
 * ═══════════════════════════════════════════════════════════
 * ✅ إجمالي الكميات المباعة من الطلبات المسلَّمة فقط
 * ═══════════════════════════════════════════════════════════
 */
public function getTotalSoldAttribute(): int
{
    // ✅ 1. إذا وصلت من withSum (أسرع طريقة — 0 استعلام إضافي)
    if (array_key_exists('delivered_sales_sum', $this->attributes)) {
        return (int) ($this->attributes['delivered_sales_sum'] ?? 0);
    }

    // ✅ 2. إذا كانت orderItems محمّلة (eager loaded)
    if ($this->relationLoaded('orderItems')) {
        return (int) $this->orderItems
            ->filter(fn($item) => $item->subOrder && $item->subOrder->status === 'delivered')
            ->sum('quantity');
    }

    // ⚠️ 3. fallback (استعلام — آخر حل)
    return (int) $this->orderItems()
        ->whereHas('subOrder', fn($q) => $q->where('status', 'delivered'))
        ->sum('quantity');
}

/**
 * ═══════════════════════════════════════════════════════════
 * ✅ المخزون الحالي (variants + quantity fallback)
 * ═══════════════════════════════════════════════════════════
 */
public function getCurrentStockAttribute(): int
{
    // ✅ إن كانت variants محمّلة — استخدام فوري
    if ($this->relationLoaded('variants')) {
        $variantsStock = (int) $this->variants->sum('quantity');
    } else {
        $variantsStock = (int) $this->variants()->sum('quantity');
    }

    $productQty = (int) ($this->quantity ?? 0);

    return $variantsStock > 0 ? $variantsStock : $productQty;
}

/**
 * ═══════════════════════════════════════════════════════════
 * ✅ إجمالي الوارد لهذا المنتج = المباع + المخزون الحالي
 * ═══════════════════════════════════════════════════════════
 */
public function getTotalIncomingAttribute(): int
{
    return $this->total_sold + $this->current_stock;
}

/**
 * ═══════════════════════════════════════════════════════════
 * ✅ نسبة المبيعات (0-100)
 * ═══════════════════════════════════════════════════════════
 */
public function getSoldPercentageAttribute(): int
{
    $total = $this->total_incoming;

    if ($total <= 0) return 0;

    return (int) min(100, round(($this->total_sold / $total) * 100));
}
/**
 * ✅ توليد slug فريد يدعم العربية.
 */
static function generateUniqueSlug(string $name): string
{
    // جرّب Str::slug أولاً (يعمل مع اللاتيني)
    $slug = Str::slug($name);

    // إذا كان فارغاً (الاسم عربي بالكامل) → استخدم transliteration بسيط
    if (empty($slug)) {
        $slug = 'product-' . Str::random(8);
    }

    // ضمان الفريد
    $original = $slug;
    $counter = 1;
    while (static::where('slug', $slug)->exists()) {
        $slug = $original . '-' . $counter++;
    }

    return $slug;
}
}


