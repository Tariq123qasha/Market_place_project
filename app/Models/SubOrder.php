<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\OrderDocument;

use Illuminate\Support\Str;

class SubOrder extends Model
{
    protected $fillable = [
        'order_id',
        'sub_order_number',
        'branch_id',
        'store_id',
        'subtotal',
        'shipping_total',
        'tax_total',
        'discount_total',
        'grand_total',
        'commission_rate',
        'commission_amount',
        'branch_earning',
        'shipping_method',
        'shipping_tracking_number',
        'shipping_company',
        'status',
        'confirmed_at',
        'processing_at',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
        'branch_notes',
        'payout_status',
        'payout_at',
        'delivery_task_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'branch_earning' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'processing_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'payout_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SubOrder $subOrder) {
            if (empty($subOrder->sub_order_number)) {
                $subOrder->sub_order_number = 'SUB-' . date('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    /**
     * الطلب الرئيسي
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

// داخل الكلاس:
public function documents(): HasMany
{
    return $this->hasMany(OrderDocument::class, 'sub_order_id');
}
    /**
     * الفرع
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(branch::class);
    }

    /**
     * المتجر
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * عناصر الطلب الفرعي
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'sub_order_id');
    }

public function shipments(): HasMany
{
    return $this->hasMany(Shipment::class);
}
    /**
     * سجل تغييرات الحالة
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'sub_order_id');
    }
     /**
     * ✅ علاقة أرباح الفرع لهذا الطلب الفرعي
     */
    public function branchEarning()
    {
        return $this->hasOne(branchEarning::class, 'sub_order_id');
    }
    public function deliveryTask(): BelongsTo
{
    return $this->belongsTo(\App\Models\DeliveryTask::class);
}
}