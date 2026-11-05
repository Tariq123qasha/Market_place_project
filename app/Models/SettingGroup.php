<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SettingGroup extends Model
{
    /**
     * الخصائص القابلة للتعبئة.
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'icon',
        'position',
        'is_active',
    ];

    /**
     * التحويلات.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    /**
     * نطاق المجموعات النشطة.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * نطاق الترتيب حسب الموضع.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}