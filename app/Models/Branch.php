<?php

namespace App\Models;
use App\Models\Product;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\SubOrder;

use App\Models\BranchShippingSettings;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'status',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'plan',
        'plan_started_at',
        'plan_expires_at',
        'commission_rate',
        'commission_type',
        'average_rating',
        'total_reviews',
        'rating_breakdown',
        'total_products',
        'total_orders',
        'total_revenue',
        'cancellation_rate',
        'response_rate',
        'bank_name',
        'bank_account_name',
        'bank_iban',
        'bank_account_number',
        'payout_method',
        'vacation_mode',
        'vacation_start',
        'vacation_end',
        'vacation_message',
        'allow_orders_during_vacation',
        'last_active_at','primary_warehouse_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'plan_started_at' => 'datetime',
        'plan_expires_at' => 'datetime',
        'vacation_start' => 'datetime',
        'vacation_end' => 'datetime',
        'last_active_at' => 'datetime',
        'vacation_mode' => 'boolean',
        'allow_orders_during_vacation' => 'boolean',
        'rating_breakdown' => 'array',
        'average_rating' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'total_revenue' => 'decimal:2',
    ];


// داخل كلاس Branch
public function subOrders(): HasMany
{
    return $this->hasMany(SubOrder::class);
}
    /**
     * العلاقة مع المستخدم
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

/**
 * ✅ مندوبو هذا البائع.
 */
public function deliveryAgents(): HasMany
{
    return $this->hasMany(DeliveryAgent::class, 'branch_id');
}
public function adPurchases(): HasMany
{
    return $this->hasMany(\App\Models\BranchAdPurchase::class);
}

    /**
     * العلاقة مع المتجر
     */
    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    /**
     * العلاقة مع المستندات
     */
    public function documents(): HasMany
    {
        return $this->hasMany(BranchDocument::class);
    }

    /**
     * العلاقة مع سجل التدقيق
     */
       public function auditLogs(): HasMany
    {
        // ✅ تحديد المفتاح الأجنبي بشكل صريح
        return $this->hasMany(BranchAuditLog::class, 'branch_id');
    }

    /**
     * العلاقة مع مناطق الشحن
     */
    public function shippingZones(): HasMany
    {
        return $this->hasMany(ShippingZone::class);
    }

    /**
     * العلاقة مع رصيد البائع
     */
    public function balance(): HasOne
    {
        return $this->hasOne(BranchBalance::class);
    }

    /**
     * المشرف الذي وافق على البائع
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

public function products()
{
    return $this->hasMany(Product::class);
}
    /**
     * التحقق من حالة البائع
     */
 





    /**
     * إعدادات الشحن الخاصة بالبائع.
     */
    public function shippingSettings(): HasOne
    {
        return $this->hasOne(BranchShippingSettings::class);
    }
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * نطاق البائعين النشطين
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
public function warehouses(): HasMany
{
    return $this->hasMany(Warehouse::class);
}

public function suppliers(): HasMany
{
    return $this->hasMany(Supplier::class);
}
    /**
     * نطاق البائعين المعلقين
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
    public function primaryWarehouse(): BelongsTo
{
    return $this->belongsTo(\App\Models\Warehouse::class, 'primary_warehouse_id');
}

}