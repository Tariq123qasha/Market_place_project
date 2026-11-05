<?php

namespace App\Models;

use App\Enums\Delivery\RtoReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeliveryRto extends Model
{
    protected $table = 'delivery_rto';

    protected $fillable = [
        'task_id', 'agent_id', 'rto_warehouse_id', 'rto_number',
        'reason', 'description', 'items_snapshot', 'pieces_count', 'total_value',
        'initiated_at', 'agent_left_customer_at', 'arrived_warehouse_at',
        'received_by', 'received_at',
        'inspection_result', 'inspection_photos', 'inspection_notes',
        'status', 'rto_cost', 'refund_issued', 'refunded_at', 'refund_transaction_id',
        'agent_compensation', 'return_request_id',
    ];

    protected $casts = [
        'reason'                 => RtoReason::class,
        'items_snapshot'         => 'array',
        'inspection_photos'      => 'array',
        'pieces_count'           => 'integer',
        'total_value'            => 'decimal:2',
        'rto_cost'               => 'decimal:2',
        'agent_compensation'     => 'decimal:2',
        'refund_issued'          => 'boolean',
        'initiated_at'           => 'datetime',
        'agent_left_customer_at' => 'datetime',
        'arrived_warehouse_at'   => 'datetime',
        'received_at'            => 'datetime',
        'refunded_at'            => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $rto) {
            if (empty($rto->rto_number)) {
                $year = date('Y');
                $count = self::whereYear('created_at', $year)->count();
                $rto->rto_number = 'RTO-' . $year . '-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'rto_warehouse_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function refundTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'refund_transaction_id');
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }
}