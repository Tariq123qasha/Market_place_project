<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAgentRating extends Model
{
    protected $fillable = [
        'agent_id', 'task_id', 'customer_id', 'rated_by',
        'rater_type',
        'overall_rating', 'speed_rating', 'behavior_rating',
        'professionalism_rating', 'appearance_rating',
        'communication_rating', 'accuracy_rating',
        'comment', 'is_public', 'is_flagged',
        'agent_reply', 'agent_replied_at',
    ];

    protected $casts = [
        'overall_rating'         => 'integer',
        'speed_rating'           => 'integer',
        'behavior_rating'        => 'integer',
        'professionalism_rating' => 'integer',
        'appearance_rating'      => 'integer',
        'communication_rating'   => 'integer',
        'accuracy_rating'        => 'integer',
        'is_public'              => 'boolean',
        'is_flagged'             => 'boolean',
        'agent_replied_at'       => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ratedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by');
    }

    public function scopeCustomer($q)
    {
        return $q->where('rater_type', 'customer');
    }

    public function scopeAdmin($q)
    {
        return $q->where('rater_type', 'admin');
    }

    public function scopePublic($q)
    {
        return $q->where('is_public', true);
    }

    public function scopePositive($q)
    {
        return $q->where('overall_rating', '>=', 4);
    }

    public function scopeNegative($q)
    {
        return $q->where('overall_rating', '<=', 2);
    }
}