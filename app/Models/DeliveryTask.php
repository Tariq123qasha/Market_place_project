<?php

namespace App\Models;

use App\Enums\Delivery\TaskPriority;
use App\Enums\Delivery\TaskStatus;
use App\Enums\Delivery\TaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DeliveryTask extends Model
{
    use SoftDeletes;
    use HasFactory;  

   protected $fillable = [
    'task_number', 'order_id', 'sub_order_id', 'shipment_id',
    'customer_id', 'branch_id',
    'pickup_warehouse_id', 'delivery_address_id',
    'delivery_address_snapshot', 'delivery_lat', 'delivery_lng',
    'agent_id', 'assignment_method', 'assigned_by',
    'assigned_at', 'accepted_at', 'rejected_at', 'rejection_reason',
    'current_offered_agent_id', 'current_offer_expires_at', 'current_offer_rank',
    'status', 'priority', 'task_type',
    'pieces_count', 'total_weight_kg', 'task_value',
    'base_commission', 'bonus_commission',
    'offered_at', 'warehouse_arrived_at', 'picked_up_at',
    'customer_arrived_at', 'delivered_at', 'failed_at',
    'postponed_at', 'rto_at', 'cancelled_at',
    'due_at', 'sla_breached', 'total_minutes',
    'attempt_count', 'rejection_count', 'is_rto',
    'batch_id',
    'tracking_token', 'tracking_expires_at', 'tracking_settings',
    'tracking_views', 'tracking_last_viewed_at',
    'agent_notes', 'admin_notes',

    // ✅ التصعيد
    'escalated_at',
    'escalation_count',
];

    protected $casts = [
        'status'                    => TaskStatus::class,
        'priority'                  => TaskPriority::class,
        'task_type'                 => TaskType::class,
        'delivery_address_snapshot' => 'array',
        'tracking_settings'         => 'array',
        'delivery_lat'              => 'decimal:7',
        'delivery_lng'              => 'decimal:7',
        'total_weight_kg'           => 'decimal:2',
        'task_value'                => 'decimal:2',
        'base_commission'           => 'decimal:2',
        'bonus_commission'          => 'decimal:2',
        'assigned_at'               => 'datetime',
        'accepted_at'               => 'datetime',
        'rejected_at'               => 'datetime',
        'current_offer_expires_at'  => 'datetime',
        'offered_at'                => 'datetime',
        'warehouse_arrived_at'      => 'datetime',
        'picked_up_at'              => 'datetime',
        'customer_arrived_at'       => 'datetime',
        'delivered_at'              => 'datetime',
        'failed_at'                 => 'datetime',
        'postponed_at'              => 'datetime',
        'rto_at'                    => 'datetime',
        'cancelled_at'              => 'datetime',
        'due_at'                    => 'datetime',
        'tracking_expires_at'       => 'datetime',
        'tracking_last_viewed_at'   => 'datetime',
        'sla_breached'              => 'boolean',
        'is_rto'                    => 'boolean',
        'pieces_count'              => 'integer',
        'attempt_count'             => 'integer',
        'rejection_count'           => 'integer',
        'current_offer_rank'        => 'integer',
        'total_minutes'             => 'integer',
        'tracking_views'            => 'integer',
        'escalated_at'     => 'datetime',   // ✅ أضف
'escalation_count' => 'integer',    // ✅ أضف
    ];

    protected static function booted(): void
    {
        static::creating(function (self $task) {
            if (empty($task->task_number)) {
                $task->task_number = self::generateTaskNumber();
            }
            if (empty($task->tracking_token)) {
                $task->tracking_token = hash('sha256', Str::uuid() . microtime(true));
            }
            if (empty($task->tracking_expires_at)) {
                $task->tracking_expires_at = now()->addDays(7);
            }
        });
    }
  
protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
{
    return \Database\Factories\Delivery\DeliveryTaskFactory::new();
}
  
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function pickupWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'pickup_warehouse_id');
    }

    public function deliveryAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'delivery_address_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function currentOfferedAgent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'current_offered_agent_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DeliveryTaskLog::class, 'task_id')->orderByDesc('created_at');
    }

    public function proof(): HasOne
    {
        return $this->hasOne(DeliveryProof::class, 'task_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(DeliveryAttempt::class, 'task_id')->orderBy('attempt_number');
    }

    public function rto(): HasOne
    {
        return $this->hasOne(DeliveryRto::class, 'task_id');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(DeliveryCommission::class, 'task_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DeliveryAgentLocation::class, 'task_id');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(DeliveryAgentRating::class, 'task_id')
            ->where('rater_type', 'customer');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'sub_order_id', 'sub_order_id');
    }

    // ═══════════════════════════════════════════════════════════
    // Scopes
    // ═══════════════════════════════════════════════════════════

    public function scopePendingAssignment($q)
    {
        return $q->where('status', TaskStatus::PENDING_ASSIGNMENT->value);
    }

    public function scopeActive($q)
    {
        return $q->whereNotIn('status', [
            TaskStatus::DELIVERED->value,
            TaskStatus::RETURNED_TO_ORIGIN->value,
            TaskStatus::CANCELLED->value,
        ]);
    }

    public function scopeForAgent($q, int $agentId)
    {
        return $q->where('agent_id', $agentId);
    }

    public function scopeDelivered($q)
    {
        return $q->where('status', TaskStatus::DELIVERED->value);
    }

    public function scopeFailed($q)
    {
        return $q->where('status', TaskStatus::FAILED->value);
    }

    public function scopeRto($q)
    {
        return $q->where('is_rto', true);
    }

    public function scopeUrgent($q)
    {
        return $q->where('priority', TaskPriority::URGENT->value);
    }

    public function scopeExpiredOffers($q)
    {
        return $q->where('status', TaskStatus::OFFERED_TO_AGENT->value)
            ->where('current_offer_expires_at', '<', now());
    }

    public function scopeOverdue($q)
    {
        return $q->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->active();
    }

    // ═══════════════════════════════════════════════════════════
    // Accessors
    // ═══════════════════════════════════════════════════════════

    public function getTotalCommissionAttribute(): float
    {
        return (float) ($this->base_commission + $this->bonus_commission);
    }

    public function getIsActiveAttribute(): bool
    {
        return !$this->status->isTerminal();
    }

    public function getHasProofAttribute(): bool
    {
        return $this->proof()->exists();
    }

    public function getTrackingUrlAttribute(): ?string
    {
        return $this->tracking_token
            ? route('delivery.track.public', ['token' => $this->tracking_token])
            : null;
    }

    public function getCanBeReassignedAttribute(): bool
    {
        return in_array($this->status, [
            TaskStatus::PENDING_ASSIGNMENT,
            TaskStatus::REJECTED,
            TaskStatus::EXPIRED_OFFER,
            TaskStatus::FAILED,
            TaskStatus::POSTPONED,
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════════════

    public static function generateTaskNumber(): string
    {
        $year = date('Y');
        $last = self::whereYear('created_at', $year)
            ->lockForUpdate()
            ->count();
        return 'DT-' . $year . '-' . str_pad($last + 1, 6, '0', STR_PAD_LEFT);
    }
// ✅ هل يمكن تصعيدها الآن؟
public function getCanBeEscalatedAttribute(): bool
{
    if ($this->status !== TaskStatus::PENDING_ASSIGNMENT) {
        return false;
    }
    if (!is_null($this->agent_id)) {
        return false;
    }
    if (($this->escalation_count ?? 0) >= 5) {
        return false;
    }
    if ($this->escalated_at && $this->escalated_at->gt(now()->subMinutes(30))) {
        return false;
    }

    return true;
}

// ✅ تصعيد المهمة — يمنع التكرار ويحدّث العدّاد بأمان
public function escalate(string $reason, int $maxEscalations = 5): bool
{
    // فحص الشروط
    if ($this->status !== TaskStatus::PENDING_ASSIGNMENT) {
        return false;
    }
    if (!is_null($this->agent_id)) {
        return false;
    }
    if (($this->escalation_count ?? 0) >= $maxEscalations) {
        return false;
    }
    if ($this->escalated_at && $this->escalated_at->gt(now()->subMinutes(30))) {
        return false;
    }

    $newCount = ($this->escalation_count ?? 0) + 1;

    $this->forceFill([
        'escalated_at'     => now(),
        'escalation_count' => $newCount,
        'admin_notes'      => trim(
            ($this->admin_notes ?? '') .
            "\n[تصعيد #{$newCount} - " . now()->format('Y-m-d H:i') . "] " .
            $reason
        ),
    ])->save();

    $this->refresh();

    return true;
}
    public function markDueAt(int $minutes = 1440): void
    {
        $this->update(['due_at' => now()->addMinutes($minutes)]);
    }
}