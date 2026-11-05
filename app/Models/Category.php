<?php

namespace App\Models;
use App\Models\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image_url',
        'commission_rate',
        'is_active',
        'depth',
        'position',
        'products_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'depth' => 'integer',
        'position' => 'integer',
        'products_count' => 'integer',
        'commission_rate' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
/**
     * ✅ رابط الصورة الكامل (يستخدم asset() تلقائياً).
     */
    public function getImageUrlAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // إذا كانت القيمة رابط خارجي → أعده كما هو
        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return asset('category_image/' . $value);
    }

    /**
     * ✅ هل للتصنيف صورة؟
     */
    public function hasImage(): bool
    {
        return !empty($this->attributes['image_url']);
    }
    /**
     * التصنيف الأب
     */
  public function parent(): BelongsTo
{
    return $this->belongsTo(Category::class, 'parent_id');
}

    /**
     * التصنيفات الفرعية
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * المنتجات المرتبطة بالتصنيف
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * المتاجر المرتبطة بالتصنيف
     */
    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    /**
     * الخصائص المرتبطة بالتصنيف (Many-to-Many)
     */
    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'category_attribute')
            ->withPivot('is_required_override', 'position')
            ->withTimestamps();
    }

    /**
     * التصنيفات الرئيسية فقط
     */
    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * التصنيفات النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}