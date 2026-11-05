<?php
// app/Models/MenuItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_id',
        'parent_id',
        'type',
        'title',
        'url',
        'target',
        'icon_class',
        'reference_type',
        'reference_id',
        'position',
        'is_active',
        'show_for_guests_only',
        'show_for_logged_in_only',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_for_guests_only' => 'boolean',
        'show_for_logged_in_only' => 'boolean',
        'position' => 'integer',
    ];

    /**
     * القائمة الأب
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * العنصر الأب (للقوائم المتعددة المستويات)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /**
     * العناصر الفرعية
     */
    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('position');
    }
}