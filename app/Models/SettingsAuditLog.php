<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettingsAuditLog extends Model
{
    protected $table = 'settings_audit_log';
    /**
     * الخصائص القابلة للتعبئة.
     */
    protected $fillable = [
        'setting_key',
        'user_id',
        'old_value',
        'new_value',
        'ip_address',
        'user_agent',
    ];

    /**
     * العلاقة مع المستخدم.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * نطاق السجلات حسب المفتاح.
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('setting_key', $key);
    }

    /**
     * نطاق السجلات حسب المستخدم.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * نطاق السجلات الحديثة.
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}