<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRequest extends Model
{
    protected $fillable = [
        'return_number',
        'order_id',
        'sub_order_id',
        'order_item_id',
        'customer_id',
        'branch_id',
        'product_id',
        'request_type',
        'return_reason_id',
        'return_reason_text',
        'description',
        'quantity',
        'images',
        'status',
        'branch_decision',
        'branch_decision_at',
        'branch_decision_reason',
        'branch_notes',
        'refund_method',
        'refund_amount',
        'product_refund',
        'tax_refund',
        'shipping_refund',
        'return_shipping_cost',
        'return_shipping_paid_by',
        'refund_transaction_id',
        'replacement_product_id',
        'replacement_variant_id',
        'replacement_sub_order_id',
        'return_tracking_number',
        'return_carrier',
        'return_label_url',
        'return_pickup_address_id',
        'return_pickup_scheduled_at',
        'customer_shipped_at',
        'branch_received_at',
        'inspected_at',
        'refunded_at',
        'completed_at',
        'cancelled_at',
        'branch_response_deadline',
        'customer_return_deadline',
        'escalated_at',
        'escalated_reason',
        'escalated_to',
        'admin_decision',
        'admin_decision_at',
    ];

    protected $casts = [
        'images' => 'array',
        'branch_decision_at' => 'datetime',
        'return_pickup_scheduled_at' => 'datetime',
        'customer_shipped_at' => 'datetime',
        'branch_received_at' => 'datetime',
        'inspected_at' => 'datetime',
        'refunded_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'branch_response_deadline' => 'datetime',
        'customer_return_deadline' => 'datetime',
        'escalated_at' => 'datetime',
        'admin_decision_at' => 'datetime',
        'refund_amount' => 'decimal:2',
        'product_refund' => 'decimal:2',
        'tax_refund' => 'decimal:2',
        'shipping_refund' => 'decimal:2',
        'return_shipping_cost' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(ReturnReason::class, 'return_reason_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ReturnActivityLog::class);
    }
// في نموذج ReturnRequest
public function getImagesAttribute($value)
{
    $images = json_decode($value, true) ?? [];
    
    return array_map(function ($image) {
        return is_array($image) ? ($image['path'] ?? $image['url'] ?? null) : $image;
    }, $images);
}
    public function replacementProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'replacement_product_id');
    }

    public function replacementVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'replacement_variant_id');
    }

    public function refundTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'refund_transaction_id');
    }
}