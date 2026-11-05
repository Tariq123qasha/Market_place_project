<?php
// app/Models/Page.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'featured_image',
        'status',
        'is_system_page',
        'published_at',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'template',
        'position',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_system_page' => 'boolean',
        'published_at' => 'datetime',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Page $page) {
            if (empty($page->slug)) {
                $page->slug = Str::slug($page->title);
            }
            if ($page->status === 'published' && !$page->published_at) {
                $page->published_at = now();
            }
        });

        static::updating(function (Page $page) {
            if ($page->status === 'published' && !$page->published_at) {
                $page->published_at = now();
            }
        });
    }

    /**
     * منشئ الصفحة
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * آخر معدّل للصفحة
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * هل الصفحة منشورة؟
     */
    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}