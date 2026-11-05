<?php
// app/Models/PaymentAttempt.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    protected $fillable = [
        'transaction_id',
        'order_id',
        'gateway_id',
        'attempt_number',
        'amount',
        'currency',
        'status',
        'error_code',
        'error_message',
        'gateway_response',
        'ip_address',
        'user_agent',
        'duration_ms',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
        'attempt_number' => 'integer',
        'duration_ms' => 'integer',
    ];

    // ==================== العلاقات ====================

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'gateway_id');
    }

    // ==================== الدوال المساعدة ====================

    public function markAsSuccess(array $response = null): void
    {
        $this->update([
            'status' => 'success',
            'gateway_response' => $response ?? $this->gateway_response,
        ]);
    }

    public function markAsFailed(string $errorMessage = null, string $errorCode = null): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'error_code' => $errorCode,
        ]);
    }

    public function markAsTimeout(): void
    {
        $this->update(['status' => 'timeout']);
    }
}