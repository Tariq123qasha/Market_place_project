<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compare extends Model
{
    protected $fillable = [
        'customer_id',
        'category_id',
        'items_count',
    ];

    protected $casts = [
        'items_count' => 'integer',
    ];

    /**
     * العميل صاحب المقارنة
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * التصنيف المشترك للمقارنة
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * عناصر المقارنة
     */
    public function items(): HasMany
    {
        return $this->hasMany(CompareItem::class)->orderBy('position');
    }

    /**
     * تحديث عدد العناصر
     */
    public function updateItemsCount(): void
    {
        $this->items_count = $this->items()->count();
        $this->save();
    }
}