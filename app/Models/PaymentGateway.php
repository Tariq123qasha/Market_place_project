<?php
// app/Models/PaymentGateway.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class PaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'code',
        'display_name',
        'description',
        'logo_url',
        'api_key',
        'api_secret',
        'merchant_id',
        'webhook_secret',
        'base_url',
        'sandbox_url',
        'is_active',
        'is_sandbox',
        'supported_currencies',
        'supported_countries',
        'fixed_fee',
        'percentage_fee',
        'fee_applied_to',
        'position',
        'settings',
        'last_health_check_at',
        'health_status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_sandbox' => 'boolean',
        'supported_currencies' => 'array',
        'supported_countries' => 'array',
        'settings' => 'array',
        'fixed_fee' => 'decimal:2',
        'percentage_fee' => 'decimal:2',
        'position' => 'integer',
        'last_health_check_at' => 'datetime',
    ];

    protected $hidden = [
        'api_key',
        'api_secret',
        'webhook_secret',
    ];

    // ==================== العلاقات ====================

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'gateway_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class, 'gateway_id');
    }

    // ==================== الدوال المساعدة ====================

    public function getDecryptedApiKey(): ?string
    {
        return $this->api_key ? Crypt::decryptString($this->api_key) : null;
    }

    public function getDecryptedApiSecret(): ?string
    {
        return $this->api_secret ? Crypt::decryptString($this->api_secret) : null;
    }

    public function getDecryptedWebhookSecret(): ?string
    {
        return $this->webhook_secret ? Crypt::decryptString($this->webhook_secret) : null;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function supportsCurrency(string $currency): bool
    {
        if (empty($this->supported_currencies)) return true;
        return in_array($currency, $this->supported_currencies);
    }

    public function getBaseUrl(): string
    {
        return $this->is_sandbox ? ($this->sandbox_url ?? $this->base_url) : $this->base_url;
    }

    public function calculateFee(float $amount): float
    {
        $fee = $this->fixed_fee + ($amount * ($this->percentage_fee / 100));
        return round($fee, 2);
    }

    // ==================== Scopes ====================

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }
}