<?php
// app/Models/FaqSection.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FaqSection extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon_class',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (FaqSection $section) {
            if (empty($section->slug)) {
                $section->slug = Str::slug($section->name);
            }
        });
    }

    /**
     * الأسئلة المرتبطة بالقسم
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'section_id')->orderBy('position');
    }
}