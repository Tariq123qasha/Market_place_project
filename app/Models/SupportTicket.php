<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $fillable = [
        'ticket_number', 'user_id', 'user_type', 'type', 'department',
        'priority', 'subject', 'description', 'order_id', 'sub_order_id',
        'product_id', 'status', 'assigned_to', 'assigned_at',
        'escalated_to', 'escalated_at', 'escalation_reason',
        'first_response_at', 'resolved_at', 'closed_at', 'reopened_at',
        'rating', 'rating_comment', 'rated_at','delivery_task_id',
'delivery_agent_id',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'escalated_at' => 'datetime',
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'reopened_at' => 'datetime',
        'rated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function escalatedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to');
    }
public function replies(): HasMany
{
    return $this->hasMany(TicketReply::class, 'ticket_id');
}

public function activities(): HasMany
{
    return $this->hasMany(TicketActivityLog::class, 'ticket_id');
}

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }public function deliveryTask(): BelongsTo
{
    return $this->belongsTo(\App\Models\DeliveryTask::class);
}

public function deliveryAgent(): BelongsTo
{
    return $this->belongsTo(\App\Models\DeliveryAgent::class);
}
public function scopeDeliveryIncidents($query)
{
    return $query->where('type', 'delivery_incident');
}


}