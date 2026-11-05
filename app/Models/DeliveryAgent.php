<?php

namespace App\Models;

use App\Enums\Delivery\AgentStatus;
use App\Enums\Delivery\AgentType;
use App\Enums\Delivery\AvailabilityState;
use App\Enums\Delivery\WorkloadState;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryAgent extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $fillable = [
        'user_id', 'branch_id', 'employee_number', 'full_name', 'short_name',
        'agent_type', 'role_level', 'primary_warehouse_id', 'status',
        'phone', 'phone_alternate', 'whatsapp', 'email', 'avatar_url',
        'gender', 'birth_date', 'nationality',
        'national_id', 'national_id_front', 'national_id_back', 'national_id_expiry',
        'kyc_status', 'kyc_verified_at', 'kyc_verified_by', 'kyc_notes',
        'security_check_status',
        'driver_license_number', 'driver_license_image', 'driver_license_expiry',
        'vehicle', 'address_id', 'home_latitude', 'home_longitude',
        'emergency_contact',
        'contract_type', 'contract_start_at', 'contract_end_at',
        'salary_base', 'commission_type', 'commission_value',
        'bank_name', 'bank_iban', 'bank_account_name', 'bank_swift',
        'rating_avg', 'rating_count', 'total_deliveries', 'total_failures',
        'total_rto', 'current_load', 'today_completed',
        'presence', 'workload', 'in_shift', 'current_shift_id',
        'last_lat', 'last_lng', 'last_ping_at',
        'monthly_snapshots',
        'hired_at', 'last_promotion_at', 'last_evaluation_at',
    ];

    protected $casts = [
        'agent_type'            => AgentType::class,
        'status'                => AgentStatus::class,
        'presence'              => AvailabilityState::class,
        'workload'              => WorkloadState::class,
        'in_shift'              => 'boolean',
        'vehicle'               => 'array',
        'emergency_contact'     => 'array',
        'monthly_snapshots'     => 'array',
        'birth_date'            => 'date',
        'national_id_expiry'    => 'date',
        'driver_license_expiry' => 'date',
        'contract_start_at'     => 'date',
        'contract_end_at'       => 'date',
        'kyc_verified_at'       => 'datetime',
        'last_ping_at'          => 'datetime',
        'hired_at'              => 'datetime',
        'last_promotion_at'     => 'datetime',
        'last_evaluation_at'    => 'datetime',
        'rating_avg'            => 'decimal:2',
        'salary_base'           => 'decimal:2',
        'commission_value'      => 'decimal:2',
        'home_latitude'         => 'decimal:7',
        'home_longitude'        => 'decimal:7',
        'last_lat'              => 'decimal:7',
        'last_lng'              => 'decimal:7',
        'current_load'          => 'integer',
        'total_deliveries'      => 'integer',
        'total_failures'        => 'integer',
        'total_rto'             => 'integer',
        'today_completed'       => 'integer',
        'rating_count'          => 'integer',
    ];

    // ═══════════════════════════════════════════════════════════
    // Factory
    // ═══════════════════════════════════════════════════════════

    protected static function newFactory(): Factory
    {
        return \Database\Factories\Delivery\DeliveryAgentFactory::new();
    }

    // ═══════════════════════════════════════════════════════════
    // العلاقات
    // ═══════════════════════════════════════════════════════════

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function primaryWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'primary_warehouse_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function kycVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kyc_verified_by');
    }

    public function currentShift(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgentShift::class, 'current_shift_id');
    }

    public function zones(): HasMany
    {
        return $this->hasMany(DeliveryAgentZone::class, 'agent_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DeliveryAgentLocation::class, 'agent_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class, 'agent_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(DeliveryAgentShift::class, 'agent_id');
    }

    public function activeTasks(): HasMany
    {
        return $this->tasks()->whereNotIn('status', ['delivered', 'returned_to_origin', 'cancelled']);
    }

    public function completedTasks(): HasMany
    {
        return $this->tasks()->where('status', 'delivered');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(DeliveryProof::class, 'agent_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(DeliveryAttempt::class, 'agent_id');
    }

    public function rtos(): HasMany
    {
        return $this->hasMany(DeliveryRto::class, 'agent_id');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(DeliveryCommission::class, 'agent_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(DeliveryAgentRating::class, 'agent_id');
    }

    public function activeShift(): HasOne
    {
        return $this->hasOne(DeliveryAgentShift::class, 'agent_id')
            ->where('status', 'active')
            ->latestOfMany();
    }

    /**
     * مناطق الشحن المُغطّاة (علاقة many-to-many).
     */
  // app/Models/DeliveryAgent.php

public function shippingZones(): BelongsToMany
{
    return $this->belongsToMany(
        ShippingZone::class,
        'delivery_agent_zones',
        'agent_id',
        'shipping_zone_id'
    )
        ->withPivot([
            'priority',
            'is_primary',
            'is_active',
            'starts_at',
            'expires_at',
            'coverage',   // ✅ جديد — لحفظ المدن المختارة
        ])
        ->withTimestamps();
}

    // ═══════════════════════════════════════════════════════════
    // Scopes
    // ═══════════════════════════════════════════════════════════

    public function scopeActive($q)
    {
        return $q->where('status', AgentStatus::ACTIVE->value);
    }

    public function scopeOnline($q)
    {
        return $q->where('presence', AvailabilityState::ONLINE->value);
    }

    public function scopeAvailable($q)
    {
        return $q->where('workload', WorkloadState::AVAILABLE->value);
    }

    public function scopeInShift($q)
    {
        return $q->where('in_shift', true);
    }

    public function scopeReady($q)
    {
        return $q->active()->online()->available()->inShift();
    }

    public function scopeWithLoadCapacity($q)
    {
        return $q->whereColumn('current_load', '<', 'daily_limit');
    }

    public function scopeInZone($q, float $lat, float $lng)
    {
        return $q->whereHas('zones', function ($zq) {
            $zq->where('is_active', true);
        });
    }

    public function scopeKycVerified($q)
    {
        return $q->where('kyc_status', 'verified');
    }

    public function scopeForBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForShippingZone($query, int $zoneId)
    {
        return $query->whereHas(
            'shippingZones',
            fn ($q) => $q->where('shipping_zones.id', $zoneId)
        );
    }

    public function scopeCoveringPoint($query, float $lat, float $lng, ?string $city = null)
    {
        return $query->whereHas('shippingZones', function ($q) {
            $q->where('shipping_zones.is_active', true);
        });
    }

    // ═══════════════════════════════════════════════════════════
    // Accessors
    // ═══════════════════════════════════════════════════════════

    public function getIsAvailableForTaskAttribute(): bool
    {
        return $this->status === AgentStatus::ACTIVE
            && $this->presence === AvailabilityState::ONLINE
            && $this->workload === WorkloadState::AVAILABLE
            && $this->in_shift === true;
    }

    public function getSuccessRateAttribute(): float
    {
        $total = $this->total_deliveries + $this->total_failures;
        return $total > 0 ? round(($this->total_deliveries / $total) * 100, 2) : 0.0;
    }

    public function getFullVehicleAttribute(): ?array
    {
        return $this->vehicle;
    }
}