<?php
// app/Models/Media.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $fillable = [
        'name',
        'original_name',
        'mime_type',
        'extension',
        'size',
        'file_path',
        'thumbnail_path',
        'width',
        'height',
        'folder',
        'alt_text',
        'title',
        'caption',
        'is_used',
        'uploaded_by',
    ];

    protected $casts = [
        'is_used' => 'boolean',
        'width' => 'integer',
        'height' => 'integer',
        'size' => 'integer',
    ];

    /**
     * رافع الملف
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}