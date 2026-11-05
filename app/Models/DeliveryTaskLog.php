<?php

namespace App\Models;

use App\Enums\Delivery\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * DeliveryTaskLog — سجل أحداث تغيّر حالات مهام التوصيل.
 *
 * ⚠️ ملاحظة مهمة:
 *   - `$timestamps = false` لأن الجدول يحتوي `created_at` فقط (بدون `updated_at`)
 *   - `created_at` يُعبأ تلقائياً عبر `booted()` عند كل `create()`
 */
class DeliveryTaskLog extends Model
{
    /**
     * تعطيل updated_at (الجدول يحتوي created_at فقط).
     */
    public $timestamps = false;

    /**
     * الحقول القابلة للتعبئة.
     */
    protected $fillable = [
        'task_id',
        'old_status',
        'new_status',
        'changer_type',
        'changer_id',
        'lat',
        'lng',
        'ip_address',
        'comment',
        'metadata',
        'created_at',  // ✅ مطلوب — يُعبأ تلقائياً عبر booted()
    ];

    /**
     * تحويلات الأنواع.
     */
    protected $casts = [
        'metadata'   => 'array',
        'lat'        => 'decimal:7',
        'lng'        => 'decimal:7',
        'created_at' => 'datetime',
    ];

    /**
     * القيم الافتراضية.
     */
    protected $attributes = [
        'changer_type' => 'system',
    ];

    // ═══════════════════════════════════════════════════════════════
    // ✅ الحل الأساسي — تعبئة created_at تلقائياً
    // ═══════════════════════════════════════════════════════════════
    protected static function booted(): void
    {
        static::creating(function (self $log) {
            // ✅ تعبئة created_at تلقائياً إذا لم يُمرَّر
            if (empty($log->created_at)) {
                $log->created_at = now();
            }

            // ✅ تعبئة changer_type افتراضياً
            if (empty($log->changer_type)) {
                $log->changer_type = 'system';
            }

            // ✅ تعبئة ip_address من الطلب إن لم يُمرَّر
            if (empty($log->ip_address) && app()->runningInConsole() === false) {
                $log->ip_address = request()?->ip();
            }
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // العلاقات
    // ═══════════════════════════════════════════════════════════════

    /**
     * المهمة المرتبطة.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    /**
     * المستخدم الذي قام بالتغيير (إن وُجد).
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changer_id');
    }

    // ═══════════════════════════════════════════════════════════════
    // Scopes
    // ═══════════════════════════════════════════════════════════════

    /**
     * الأحداث الحديثة (آخر N دقيقة).
     */
    public function scopeRecent($query, int $minutes = 60)
    {
        return $query->where('created_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * أحداث اليوم.
     */
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * حسب المهمة.
     */
    public function scopeForTask($query, int $taskId)
    {
        return $query->where('task_id', $taskId);
    }

    /**
     * حسب نوع المُغيّر.
     */
    public function scopeByChanger($query, string $changerType)
    {
        return $query->where('changer_type', $changerType);
    }

    /**
     * الأحداث التي غيّرت الحالة فعلاً.
     */
    public function scopeStatusChanges($query)
    {
        return $query->whereColumn('old_status', '!=', 'new_status')
            ->whereNotNull('old_status');
    }

    // ═══════════════════════════════════════════════════════════════
    // Accessors
    // ═══════════════════════════════════════════════════════════════

    /**
     * تسمية الحالة الجديدة بالعربية.
     */
    public function getNewStatusLabelAttribute(): string
    {
        if (!$this->new_status) {
            return '—';
        }

        return TaskStatus::tryFrom($this->new_status)?->label() ?? $this->new_status;
    }

    /**
     * تسمية الحالة القديمة بالعربية.
     */
    public function getOldStatusLabelAttribute(): string
    {
        if (!$this->old_status) {
            return '—';
        }

        return TaskStatus::tryFrom($this->old_status)?->label() ?? $this->old_status;
    }

    /**
     * تسمية نوع المُغيّر بالعربية.
     */
    public function getChangerTypeLabelAttribute(): string
    {
        return match ($this->changer_type) {
            'system'    => 'النظام',
            'agent'     => 'المندوب',
            'admin'     => 'المشرف',
            'customer'  => 'العميل',
            'warehouse' => 'المستودع',
            'branch'    => 'الفرع',
            default     => $this->changer_type ?? 'غير معروف',
        };
    }

    /**
     * أيقونة نوع المُغيّر.
     */
    public function getChangerIconAttribute(): string
    {
        return match ($this->changer_type) {
            'system'    => 'fa-robot',
            'agent'     => 'fa-motorcycle',
            'admin'     => 'fa-user-shield',
            'customer'  => 'fa-user',
            'warehouse' => 'fa-warehouse',
            'branch'    => 'fa-store',
            default     => 'fa-circle',
        };
    }

    /**
     * لون نوع المُغيّر (للعرض).
     */
    public function getChangerColorAttribute(): string
    {
        return match ($this->changer_type) {
            'system'    => 'gray',
            'agent'     => 'indigo',
            'admin'     => 'purple',
            'customer'  => 'blue',
            'warehouse' => 'amber',
            'branch'    => 'green',
            default     => 'gray',
        };
    }

    /**
     * هل التغيير من النظام؟
     */
    public function getIsSystemAttribute(): bool
    {
        return $this->changer_type === 'system';
    }

    /**
     * هل التغيير حالة فعلي؟
     */
    public function getIsStatusChangeAttribute(): bool
    {
        return $this->old_status
            && $this->new_status
            && $this->old_status !== $this->new_status;
    }

    // ═══════════════════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ تسجيل حدث جديد (Static Factory).
     *
     * مثال:
     *   DeliveryTaskLog::record($task, 'offered_to_agent', 'system', 'عرض للمندوب');
     */
    public static function record(
        DeliveryTask $task,
        string $newStatus,
        string $changerType = 'system',
        ?string $comment = null,
        ?string $oldStatus = null,
        ?int $changerId = null,
        array $metadata = [],
        ?float $lat = null,
        ?float $lng = null,
    ): self {
        return self::create([
            'task_id'      => $task->id,
            'old_status'   => $oldStatus,
            'new_status'   => $newStatus,
            'changer_type' => $changerType,
            'changer_id'   => $changerId,
            'comment'      => $comment,
            'metadata'     => !empty($metadata) ? $metadata : null,
            'lat'          => $lat,
            'lng'          => $lng,
            'ip_address'   => app()->runningInConsole() ? null : request()?->ip(),
            'created_at'   => now(),
        ]);
    }

    /**
     * ✅ تسجيل تغيير حالة (مع استخراج تلقائي).
     */
    public static function recordStatusChange(
        DeliveryTask $task,
        string $oldStatus,
        string $newStatus,
        string $changerType = 'system',
        ?string $comment = null,
        ?int $changerId = null,
        array $metadata = [],
    ): self {
        return self::record(
            task: $task,
            newStatus: $newStatus,
            changerType: $changerType,
            comment: $comment,
            oldStatus: $oldStatus,
            changerId: $changerId,
            metadata: $metadata,
        );
    }
}