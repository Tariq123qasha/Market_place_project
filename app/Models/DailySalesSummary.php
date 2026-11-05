<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySalesSummary extends Model
{    protected $table = 'daily_sales_summary';
    protected $fillable = [
        'date',
        'branch_id',
        'total_orders',
        'total_items',
        'gross_sales',
        'discounts',
        'net_sales',
        'shipping_revenue',
        'tax_collected',
        'commissions',
        'refunds',
        'net_revenue',
        'payment_breakdown',
        'orders_by_status',
    ];

    protected $casts = [
        'date' => 'date',
        'total_orders' => 'integer',
        'total_items' => 'integer',
        'gross_sales' => 'decimal:2',
        'discounts' => 'decimal:2',
        'net_sales' => 'decimal:2',
        'shipping_revenue' => 'decimal:2',
        'tax_collected' => 'decimal:2',
        'commissions' => 'decimal:2',
        'refunds' => 'decimal:2',
        'net_revenue' => 'decimal:2',
        'payment_breakdown' => 'array',
        'orders_by_status' => 'array',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}