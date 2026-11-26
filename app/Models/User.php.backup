<?php

namespace App\Models;

use App\Enums\UserType;
use App\Enums\UserStatus;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
    use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, HasRoles, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'uuid',
        'first_name',
        'last_name',
        'email',
        'phone',
        'phone_country_code',
        'email_verified_at',
        'phone_verified_at',
        'password',
        'user_type',
        'status',
        'account_locked_until',
        'failed_login_attempts',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'avatar_url',
        'preferred_language',
        'preferred_currency',
        'last_login_at',
        'last_login_ip',
        'last_login_device',
        'google_id',
        'facebook_id',
        'apple_id',
        'deleted_reason',
        'can_be_restored_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'account_locked_until' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_recovery_codes' => 'array',
        'can_be_restored_until' => 'date',
        'failed_login_attempts' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->uuid = (string) Str::uuid();
            
            if (!$user->preferred_language) {
                $user->preferred_language = 'ar';
            }
            
            if (!$user->preferred_currency) {
                $user->preferred_currency = 'SAR';
            }
        });

      
    }

    // ==================== العلاقات ====================
    
    public function branch()
    {
    return $this->hasOne(Branch::class);   // ← hasOne وليس branch

    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }
public function wallet(): \Illuminate\Database\Eloquent\Relations\HasOne
{
    return $this->hasOne(\App\Models\Wallet::class);
}

    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class);
    }

    public function loginHistory()
    {
        return $this->hasMany(LoginHistory::class);
    }

public function orders(): HasMany
{
    return $this->hasMany(Order::class);
}

    public function sessions()
    {
        return $this->hasMany(UserSession::class);
    }


    // ==================== Accessors ====================
    
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getAvatarUrlAttribute($value): string
    {
        if ($value) {
            return $value;
        }
        
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->full_name) . '&background=6366f1&color=fff&size=200&font-size=0.4';
    }

    public function getUserTypeLabelAttribute(): string
    {
        return UserType::tryFrom($this->user_type)?->label() ?? $this->user_type;
    }

    public function getStatusLabelAttribute(): string
    {
        return UserStatus::tryFrom($this->status)?->label() ?? $this->status;
    }

    // ==================== الدوال المساعدة ====================
    
    public function isSuperAdmin(): bool
    {
        return $this->user_type === UserType::SUPER_ADMIN->value;
    }

    public function isAdmin(): bool
    {
        return in_array($this->user_type, [UserType::SUPER_ADMIN->value, UserType::ADMIN->value]);
    }

    public function isBranch(): bool
    {
        return $this->user_type === UserType::BRANCH->value;
    }

    public function isCustomer(): bool
    {
        return $this->user_type === UserType::CUSTOMER->value;
    }

    public function isSupportAgent(): bool
    {
        return $this->user_type === UserType::SUPPORT->value;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE->value;
    }

    public function isAccountLocked(): bool
    {
        if (!$this->account_locked_until) {
            return false;
        }
        
        return now()->lessThan($this->account_locked_until);
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function incrementLoginAttempts(): void
    {
        $this->increment('failed_login_attempts');
        
        if ($this->failed_login_attempts >= 5) {
            $this->update([
                'account_locked_until' => now()->addMinutes(15),
                'failed_login_attempts' => 0,
            ]);
        }
    }

    public function resetLoginAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'account_locked_until' => null,
        ]);
    }

    public function recordLogin(): void
    {
        $this->updateQuietly([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
            'last_login_device' => request()->userAgent(),
        ]);
    }

    public function terminateAllSessions(): void
    {
        $this->sessions()->delete();
        $this->tokens()->delete();
    }

    public function scopeActive($query)
    {
        return $query->where('status', UserStatus::ACTIVE->value);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('user_type', $type);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('first_name', 'like', "%{$search}%")
              ->orWhere('last_name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%");
        });
    }
    /**
 * حساب المندوب المرتبط (إن وُجد)
 */
/**
 * حساب المندوب المرتبط (إن وُجد).
 */
public function deliveryAgent(): \Illuminate\Database\Eloquent\Relations\HasOne
{
    return $this->hasOne(\App\Models\DeliveryAgent::class);
}

/**
 * التحقق من أن المستخدم مندوب توصيل
 */
public function isDeliveryAgent(): bool
{
    return $this->user_type === \App\Enums\UserType::DELIVERY_AGENT->value;
}
}