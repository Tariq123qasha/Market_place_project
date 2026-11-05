<?php
 use App\Models\Setting; 
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

if (!function_exists('format_currency')) {
    function format_currency($amount, $currency = 'SAR'): string
    {
        return number_format($amount, 2) . ' ر.س';
    }
}

if (!function_exists('format_date')) {
    function format_date($date, $format = 'Y-m-d'): string
    {
        if (!$date) return '';
        return Carbon::parse($date)->format($format);
    }
}

if (!function_exists('format_date_arabic')) {
    function format_date_arabic($date): string
    {
        if (!$date) return '';
        return Carbon::parse($date)->locale('ar')->translatedFormat('d F Y');
    }
}

if (!function_exists('time_ago')) {
    function time_ago($date): string
    {
        if (!$date) return '';
        return Carbon::parse($date)->locale('ar')->diffForHumans();
    }
}

if (!function_exists('generate_uuid')) {
    function generate_uuid(): string
    {
        return (string) Str::uuid();
    }
}

if (!function_exists('generate_otp')) {
    function generate_otp(int $digits = 6): string
    {
        return (string) random_int(pow(10, $digits - 1), pow(10, $digits) - 1);
    }
}

if (!function_exists('mask_email')) {
    function mask_email(string $email): string
    {
        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1] ?? '';
        
        if (strlen($name) <= 4) {
            return substr($name, 0, 1) . '***@' . $domain;
        }
        
        $maskedName = substr($name, 0, 2) . str_repeat('*', strlen($name) - 4) . substr($name, -2);
        return $maskedName . '@' . $domain;
    }
}

if (!function_exists('mask_phone')) {
    function mask_phone(string $phone): string
    {
        if (strlen($phone) <= 6) {
            return substr($phone, 0, 2) . '****';
        }
        return substr($phone, 0, 3) . '****' . substr($phone, -3);
    }
}

if (!function_exists('get_device_type')) {
    function get_device_type(): string
    {
        $userAgent = request()->userAgent();
        
        if (!$userAgent) return 'unknown';
        
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }
        
        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
            return 'mobile';
        }
        
        return 'desktop';
    }
}

if (!function_exists('get_browser_name')) {
    function get_browser_name(): string
    {
        $userAgent = request()->userAgent();
        
        if (str_contains($userAgent, 'Chrome')) return 'Chrome';
        if (str_contains($userAgent, 'Firefox')) return 'Firefox';
        if (str_contains($userAgent, 'Safari')) return 'Safari';
        if (str_contains($userAgent, 'Edge')) return 'Edge';
        
        return 'Unknown';
    }
}

if (!function_exists('get_os_name')) {
    function get_os_name(): string
    {
        $userAgent = request()->userAgent();
        
        if (str_contains($userAgent, 'Windows')) return 'Windows';
        if (str_contains($userAgent, 'Mac')) return 'macOS';
        if (str_contains($userAgent, 'Linux')) return 'Linux';
        if (str_contains($userAgent, 'Android')) return 'Android';
        if (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) return 'iOS';
        
        return 'Unknown';
    }
}

if (!function_exists('truncate_text')) {
    function truncate_text(string $text, int $limit = 100, string $end = '...'): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        
        return mb_substr($text, 0, $limit) . $end;
    }
}

// ✅ ==================== الدوال المضافة حديثاً ====================
if (!function_exists('settings')) {
    /**
     * ✅ قراءة جميع الإعدادات مرة واحدة (استعلام واحد) ثم البحث في المصفوفة.
     *
     * قبل: 15-30 استعلام في أول تحميل
     * بعد: 1 استعلام في أول تحميل، 0 بعده
     */
    function settings(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('all_settings_flat_map', 3600, function () {
            try {
                // نستخدم get() بدل pluck() للحفاظ على الـ casts (لو موجودة)
                return \App\Models\Setting::query()
                    ->select('key', 'value')
                    ->get()
                    ->mapWithKeys(fn($s) => [$s->key => $s->value])
                    ->toArray();
            } catch (\Throwable $e) {
                return [];  // جدول الإعدادات غير موجود بعد
            }
        });

        return $all[$key] ?? $default;
    }
}
if (!function_exists('settings_group')) {
    function settings_group(string $group): array
    {
        static $all = null;

        if ($all === null) {
            $all = Cache::remember('all_settings_grouped_map', 3600, function () {
                try {
                    return \App\Models\Setting::query()
                        ->select('group', 'key', 'value')
                        ->get()
                        ->groupBy('group')
                        ->map(fn($items) => $items->mapWithKeys(fn($s) => [$s->key => $s->value])->toArray())
                        ->toArray();
                } catch (\Throwable $e) {
                    return [];
                }
            });
        }

        return $all[$group] ?? [];
    }
}

if (!function_exists('platform_logo')) {
    /**
     * الحصول على شعار المنصة.
     */
    function platform_logo(): ?string
    {
        return settings('site_logo', null);
    }
}

if (!function_exists('platform_currency')) {
    /**
     * الحصول على عملة المنصة الافتراضية.
     */
    function platform_currency(): string
    {
        return settings('default_currency', 'SAR');
    }
}

if (!function_exists('platform_language')) {
    /**
     * الحصول على لغة المنصة الافتراضية.
     */
    function platform_language(): string
    {
        return settings('default_language', 'ar');
    }
}