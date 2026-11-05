<?php

namespace App\Models;

use App\Enums\ConversationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'customer_id',
        'branch_id',
        'subject',
        'context_type',
        'context_id',
        'status',
        'last_message',
        'last_message_at',
        'last_message_by',
        'unread_count_customer',
        'unread_count_branch',
        'is_blocked_by_customer',
        'is_blocked_by_branch',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'is_blocked_by_customer' => 'boolean',
        'is_blocked_by_branch' => 'boolean',
        'unread_count_customer' => 'integer',
        'unread_count_branch' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', ConversationStatus::OPEN->value);
    }
}