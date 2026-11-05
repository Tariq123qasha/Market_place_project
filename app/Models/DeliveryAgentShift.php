<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryAgentShift extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id', 'shift_code', 'shift_date', 'planned_start', 'planned_end',
        'actual_start', 'actual_end', 'status',
        'check_in_at', 'check_in_lat', 'check_in_lng',
        'check_out_at', 'check_out_lat', 'check_out_lng',
        'break_minutes', 'break_started_at',
        'overtime_minutes', 'late_minutes', 'worked_hours',
        'swapped_with_agent_id', 'swap_reason', 'notes',
    ];

    protected $casts = [
        'shift_date'             => 'date',
        'actual_start'           => 'datetime',
        'actual_end'             => 'datetime',
        'check_in_at'            => 'datetime',
        'check_out_at'           => 'datetime',
        'check_in_lat'           => 'decimal:7',
        'check_in_lng'           => 'decimal:7',
        'check_out_lat'          => 'decimal:7',
        'check_out_lng'          => 'decimal:7',
        'break_minutes'          => 'integer',
        'break_started_at'       => 'datetime',
        'overtime_minutes'       => 'integer',
        'late_minutes'           => 'integer',
        'worked_hours'           => 'decimal:2',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function swappedWith(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'swapped_with_agent_id');
    }

    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Database\Factories\Delivery\DeliveryAgentShiftFactory::new();
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeToday($q)
    {
        return $q->whereDate('shift_date', today());
    }

    public function scopeStale($query, int $hours = 16)
    {
        return $query->where('status', 'active')
            ->whereNull('check_out_at')
            ->whereNotNull('check_in_at')
            ->where('check_in_at', '<', now()->subHours($hours));
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->check_in_at !== null
            && $this->check_out_at === null;
    }

    public function isOnBreak(): bool
    {
        return $this->break_started_at !== null;
    }

    public function getCurrentWorkedMinutesAttribute(): int
    {
        if (!$this->check_in_at) {
            return 0;
        }

        $end   = $this->check_out_at ?? now();
        $total = (int) $this->check_in_at->diffInMinutes($end);

        $break = (int) ($this->break_minutes ?? 0);
        if ($this->break_started_at) {
            $break += (int) $this->break_started_at->diffInMinutes($end);
        }

        return max(0, $total - $break);
    }

    public function checkIn(float $lat, float $lng): void
    {
        if ($this->status === 'active' && $this->check_in_at) {
            throw new \DomainException('الوردية مُفعَّلة مسبقاً');
        }

        if ($this->check_out_at) {
            throw new \DomainException('الوردية مُغلقة — لا يمكن إعادة تفعيلها');
        }

        $hasOtherActive = static::where('agent_id', $this->agent_id)
            ->where('id', '!=', $this->id)
            ->where('status', 'active')
            ->whereNull('check_out_at')
            ->exists();

        if ($hasOtherActive) {
            throw new \DomainException('لديك وردية نشطة أخرى — أنهها أولاً');
        }

        $now = now();
        $lateMinutes = 0;

        if ($this->planned_start) {
            try {
                $dateStr = $this->shift_date
                    ? $this->shift_date->format('Y-m-d')
                    : now()->format('Y-m-d');

                $plannedStart = \Carbon\Carbon::parse(
                    $dateStr . ' ' . $this->planned_start
                );

                if ($now->gt($plannedStart)) {
                    $diff        = (int) $now->diffInMinutes($plannedStart);
                    $lateMinutes = abs($diff);
                }
            } catch (\Throwable $e) {
                \Log::warning('Failed to compute late_minutes', [
                    'shift_id'      => $this->id,
                    'planned_start' => $this->planned_start,
                    'error'         => $e->getMessage(),
                ]);
            }
        }

        $this->update([
            'status'       => 'active',
            'check_in_at'  => $now,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'actual_start' => $now,
            'late_minutes' => $lateMinutes,
        ]);

        $this->agent->update([
            'in_shift'         => true,
            'current_shift_id' => $this->id,
            'presence'         => 'online',
            'workload'         => 'available',
        ]);

        \Log::info('✅ Shift checked in', [
            'shift_id'     => $this->id,
            'agent_id'     => $this->agent_id,
            'late_minutes' => $lateMinutes,
        ]);
    }

    public function checkOut(float $lat, float $lng): void
    {
        if (!$this->check_in_at) {
            throw new \DomainException('لا يمكن تسجيل الخروج بدون تسجيل دخول.');
        }

        if ($this->check_out_at) {
            throw new \DomainException('الوردية مُغلقة مسبقاً.');
        }

        if ($this->break_started_at) {
            throw new \DomainException('أنهِ الاستراحة أولاً قبل تسجيل الخروج.');
        }

        $now = now();

        $breakMinutes  = (int) ($this->break_minutes ?? 0);
        $totalMinutes  = (int) $this->check_in_at->diffInMinutes($now);
        $workedMinutes = max(0, $totalMinutes - $breakMinutes);
        $workedHours   = round($workedMinutes / 60, 2);

        $defaultHours    = (int) config('agent.default_shift_hours', 8);
        $defaultMinutes  = $defaultHours * 60;
        $overtimeMinutes = max(0, $workedMinutes - $defaultMinutes);

        $this->update([
            'status'           => 'completed',
            'check_out_at'     => $now,
            'check_out_lat'    => $lat,
            'check_out_lng'    => $lng,
            'actual_end'       => $now,
            'break_minutes'    => $breakMinutes,
            'break_started_at' => null,
            'worked_hours'     => $workedHours,
            'overtime_minutes' => $overtimeMinutes,
        ]);

        $this->agent->update([
            'in_shift'         => false,
            'current_shift_id' => null,
            'presence'         => 'offline',
            'workload'         => 'unavailable',
        ]);

        \Log::info('✅ Shift checked out', [
            'shift_id'         => $this->id,
            'agent_id'         => $this->agent_id,
            'worked_hours'     => $workedHours,
            'overtime_minutes' => $overtimeMinutes,
        ]);
    }

    public function startBreak(): void
    {
        if (!$this->isActive()) {
            throw new \DomainException('الوردية ليست نشطة.');
        }

        if ($this->break_started_at) {
            throw new \DomainException('الاستراحة بدأت مسبقاً.');
        }

        $maxBreak  = (int) config('agent.break_minutes_per_shift', 60);
        $usedBreak = (int) ($this->break_minutes ?? 0);

        if ($usedBreak >= $maxBreak) {
            throw new \DomainException(
                "تجاوزت الحد الأقصى للاستراحة ({$maxBreak} دقيقة)."
            );
        }

        $this->update(['break_started_at' => now()]);

        $this->agent->update(['workload' => 'break']);

        \Log::info('☕ Break started', [
            'shift_id' => $this->id,
            'agent_id' => $this->agent_id,
        ]);
    }

    public function endBreak(): void
    {
        if (!$this->break_started_at) {
            throw new \DomainException('لا توجد استراحة نشطة.');
        }

        $duration = (int) $this->break_started_at->diffInMinutes(now());
        $total    = (int) ($this->break_minutes ?? 0) + $duration;

        $this->update([
            'break_minutes'    => $total,
            'break_started_at' => null,
        ]);

        $this->agent->update(['workload' => 'available']);

        \Log::info('☕ Break ended', [
            'shift_id'       => $this->id,
            'break_duration' => $duration,
            'total_break'    => $total,
        ]);
    }
}
