<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SearchHistory extends Model
{
    protected $table = 'search_history';

    protected $fillable = [
        'user_id',
        'session_id',
        'query',
        'normalized_query',
        'results_count',
        'source',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'results_count' => 'integer',
    ];

    // ═══ العلاقات ═══

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ═══ Scopes ═══

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForSession($query, string $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // ═══ Helpers ═══

    /**
     * توحيد نص البحث (lowercase + trim + إزالة الرموز الزائدة).
     */
    public static function normalize(string $query): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($query)),
            'UTF-8'
        );
    }
}