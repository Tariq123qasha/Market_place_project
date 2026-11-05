<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';  // ← أضف هذا السطر

    protected $fillable = [
        'order_id',
        'sub_order_id',
        'order_item_id',
        'old_status',
        'new_status',
        'changed_by',
        'changer_type',
        'comment',
        'ip_address',
    ];

    /**
     * الطلب الرئيسي
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * الطلب الفرعي
     */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    /**
     * عنصر الطلب
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * المستخدم الذي غيّر الحالة
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}