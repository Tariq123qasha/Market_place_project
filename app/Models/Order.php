<?php
// app/Models/Order.php - محدث بالكامل

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
    use App\Models\OrderDocument;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'customer_id',
        'shipping_address_id',
        'billing_address_id',
        'shipping_address_snapshot',
        'billing_address_snapshot',
        'subtotal',
        'shipping_total',
        'tax_total',
        'discount_total',
        'grand_total',
        'currency',
        'coupon_code',
        'payment_method',
        'payment_status',
        'status',
        'customer_notes',
        'admin_notes',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'billing_address_snapshot' => 'array',
        'subtotal' => 'decimal:2',
        'shipping_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-' . date('Y') . '-' . strtoupper(Str::random(8));
            }
        });
    }

    // ==================== العلاقات ====================

    /**
     * العميل صاحب الطلب
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    /**
 * آخر معاملة دفع مرتبطة بالطلب.
 */
public function payment(): HasOne
{
    return $this->hasOne(Transaction::class, 'order_id')
                ->where('type', 'payment')
                ->latestOfMany();
}

// داخل الكلاس:
public function documents(): HasMany
{
    return $this->hasMany(OrderDocument::class, 'order_id');
}

    /**
     * الطلبات الفرعية (لكل فرع)
     */
    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    /**
     * عناصر الطلب (جميع المنتجات)
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * سجل تغييرات الحالة
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    /**
     * المعاملات المالية المرتبطة بالطلب
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * عنوان الشحن
     */
    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    /**
     * عنوان الفوترة
     */
    public function billingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'billing_address_id');
    }

    // ==================== الدوال المساعدة ====================

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function getLatestTransactionAttribute()
    {
        return $this->transactions()->latest()->first();
    }
}