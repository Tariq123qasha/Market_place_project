<?php
// app/Models/Transaction.php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Transaction extends Model
{
    protected $fillable = [
        'transaction_id',
        'order_id',
        'sub_order_id',
        'customer_id',
        'gateway_id',
        'type',
        'amount',
        'currency',
        'fee_amount',
        'net_amount',
        'status',
        'gateway_transaction_id',
        'gateway_response',
        'gateway_status',
        'gateway_message',
        'payment_method',
        'card_last_four',
        'card_brand',
        'card_holder_name',
        'refund_reason',
        'original_transaction_id',
        'idempotency_key',
        'ip_address',
        'user_agent',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'gateway_response' => 'array',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->transaction_id)) {
                $transaction->transaction_id = 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(8));
            }
            if (empty($transaction->idempotency_key)) {
                $transaction->idempotency_key = 'IDEM-' . Str::uuid();
            }
        });
    }

    // ==================== العلاقات ====================

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'gateway_id');
    }

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'original_transaction_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    // ==================== الدوال المساعدة ====================

    public function isCompleted(): bool
    {
        return $this->status === PaymentStatus::COMPLETED->value;
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            PaymentStatus::PENDING->value,
            PaymentStatus::PROCESSING->value,
        ]);
    }

    public function markAsCompleted(?array $gatewayResponse = null): void
    {
        $this->update([
            'status' => PaymentStatus::COMPLETED->value,
            'gateway_response' => $gatewayResponse ?? $this->gateway_response,
            'completed_at' => now(),
        ]);

        // تحديث حالة الطلب
        if ($this->order) {
            $this->order->update([
                'payment_status' => 'paid',
                'status' => 'confirmed',
            ]);

            // تحديث الطلبات الفرعية
            $this->order->subOrders()->update(['status' => 'confirmed']);
        }
    }

    public function markAsFailed(?string $message = null): void
    {
        $this->update([
            'status' => PaymentStatus::FAILED->value,
            'gateway_message' => $message,
        ]);

        if ($this->order) {
            $this->order->update(['payment_status' => 'failed']);
        }
    }

    // ==================== Scopes ====================

    public function scopeCompleted($query)
    {
        return $query->where('status', PaymentStatus::COMPLETED->value);
    }

    public function scopeByOrder($query, int $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeByCustomer($query, int $customerId)
    {
        return $query->where('customer_id', $customerId);
    }
}