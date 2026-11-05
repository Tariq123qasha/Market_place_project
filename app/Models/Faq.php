<?php
// app/Models/Faq.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $fillable = [
        'section_id',
        'question',
        'answer',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    /**
     * قسم السؤال
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(FaqSection::class);
    }
}