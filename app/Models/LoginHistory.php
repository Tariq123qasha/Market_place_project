<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginHistory extends Model
{
    protected $table = 'login_history';

    protected $fillable = [
        'user_id',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'os',
        'location_city',
        'location_country',
        'login_successful',
        'failure_reason',
        'session_id',
        'logged_out_at','device_fingerprint',
'is_current_device',
    ];

    protected $casts = [
        'login_successful' => 'boolean',
        'logged_out_at' => 'datetime','is_current_device' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(User $user, bool $success, ?string $reason = null): self
    {
        return self::create([
            'user_id' => $user->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'device_type' => self::detectDeviceType(request()->userAgent()),
            'browser' => self::detectBrowser(request()->userAgent()),
            'os' => self::detectOS(request()->userAgent()),
            'login_successful' => $success,
            'failure_reason' => $reason,
            'session_id' => session()->getId(),
        ]);
    }

    public static function detectDeviceType(?string $userAgent): string
    {
        if (!$userAgent) return 'unknown';
        
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }
        
        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
            return 'mobile';
        }
        
        return 'desktop';
    }

    public static function detectBrowser(?string $userAgent): ?string
    {
        if (!$userAgent) return null;
        
        $browsers = [
            'Edge' => 'Edge',
            'Chrome' => 'Chrome',
            'Firefox' => 'Firefox',
            'Safari' => 'Safari',
            'Opera' => 'Opera',
        ];
        
        foreach ($browsers as $key => $browser) {
            if (str_contains($userAgent, $key)) {
                return $browser;
            }
        }
        
        return 'Other';
    }

    public static function detectOS(?string $userAgent): ?string
    {
        if (!$userAgent) return null;
        
        $systems = [
            'Windows' => 'Windows',
            'Mac' => 'macOS',
            'Linux' => 'Linux',
            'Android' => 'Android',
            'iPhone' => 'iOS',
            'iPad' => 'iOS',
        ];
        
        foreach ($systems as $key => $os) {
            if (str_contains($userAgent, $key)) {
                return $os;
            }
        }
        
        return 'Other';
    }

    public function scopeSuccessful($query)
    {
        return $query->where('login_successful', true);
    }

    public function scopeFailed($query)
    {
        return $query->where('login_successful', false);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
    public function scopeCurrentDevice($query)
{
    return $query->where('is_current_device', true);
}
}