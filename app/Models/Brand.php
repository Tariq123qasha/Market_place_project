<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'short_description',
        'logo_url',
        'banner_url',
        'website',
        'email',
        'phone',
        'meta_title',
        'meta_description',
        'products_count',
        'position',
        'is_active',
        'is_featured',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'products_count' => 'integer',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Brand $brand) {
            if (empty($brand->slug)) {
                $brand->slug = Str::slug($brand->name);
            }
        });
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
 /**
     * ✅ رابط الشعار الكامل.
     */
    public function getLogoUrlAttribute($value): ?string
{
    if (empty($value)) {
        return null;
    }

    // ✅ إذا كان رابط خارجي كامل
    if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
        return $value;
    }

    // ✅ إذا كان يبدأ بـ / → رابط نسبي جاهز
    if (str_starts_with($value, '/')) {
        return url($value);
    }

    // ✅ إذا كان يحتوي مساراً مكرراً brand_image/ → احذف البادئة
    if (str_starts_with($value, 'brand_image/')) {
        $value = substr($value, strlen('brand_image/'));
    }

    // ✅ إذا كان ملفاً فقط → أضف المجلد
    return asset('brand_image/' . ltrim($value, '/'));
}

    /**
     * ✅ رابط البانر الكامل.
     */
    public function getBannerUrlAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return asset('brand_image/' . $value);
    }
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
}