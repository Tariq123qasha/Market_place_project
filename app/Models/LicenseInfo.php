<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class LicenseInfo extends Model
{
    protected $table = 'license_info';

    protected $fillable = [
        'license_key',
        'license_hash',
        'customer_name',
        'customer_email',
        'domain',
        'issued_at',
        'expires_at',
        'grace_period_ends_at',
        'status',
        'last_verified_at',
        'cached_payload',
        'fingerprint',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'grace_period_ends_at' => 'datetime',
        'last_verified_at' => 'datetime',
        'cached_payload' => 'array',
    ];

    // ==================== Helpers ====================

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isInGracePeriod(): bool
    {
        return $this->status === 'grace';
    }

    public function isExpired(): bool
    {
        return in_array($this->status, ['expired']);
    }

    public function isInvalid(): bool
    {
        return in_array($this->status, ['invalid', 'unverified']);
    }

    public function daysUntilExpiry(): int
    {
        if (!$this->expires_at || $this->expires_at->isPast()) {
            return 0;
        }

        return (int) now()->diffInDays($this->expires_at);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active' => 'نشط',
            'grace' => 'فترة سماح',
            'expired' => 'منتهي',
            'invalid' => 'غير صالح',
            'unverified' => 'لم يتم التحقق',
            default => 'غير معروف',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active' => 'green',
            'grace' => 'yellow',
            'expired' => 'orange',
            'invalid' => 'red',
            'unverified' => 'gray',
            default => 'gray',
        };
    }

    /**
     * الحصول على السجل الحالي (Singleton).
     */
    public static function current(): ?self
    {
        return self::latest('id')->first();
    }
}