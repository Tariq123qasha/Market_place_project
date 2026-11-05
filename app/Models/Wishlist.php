<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Wishlist extends Model
{
    protected $fillable = [
        'customer_id',
        'name',
        'slug',
        'description',
        'is_public',
        'public_token',
        'is_default',
        'is_active',
        'items_count',
        'total_value',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'items_count' => 'integer',
        'total_value' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Wishlist $wishlist) {
            if (empty($wishlist->slug)) {
                $wishlist->slug = Str::slug($wishlist->name);
            }
            if ($wishlist->is_public && empty($wishlist->public_token)) {
                $wishlist->public_token = Str::random(40);
            }
        });
    }

    /**
     * العميل صاحب القائمة
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * عناصر القائمة
     */
    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /**
     * تحديث إحصائيات القائمة
     */
    public function updateStats(): void
    {
        $this->items_count = $this->items()->count();
        $this->total_value = $this->items()
            ->where('is_available', true)
            ->sum('current_price');
        $this->save();
    }

    /**
     * نطاق القائمة الافتراضية
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}