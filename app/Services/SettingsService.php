<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\SettingsAuditLog;
use App\Models\TaxRate;
use App\Models\User;
use App\Settings\EmailSettings;
use App\Settings\GeneralSettings;
use App\Settings\PaymentSettings;
use App\Settings\SecuritySettings;
use App\Settings\ShippingSettings;
use App\Settings\StoreSettings;
use App\Settings\TaxSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelSettings\Settings;

class SettingsService
{
    /**
     * مدة الكاش (24 ساعة).
     */
    private const CACHE_TTL = 86400;

    /**
     * قائمة مجموعات الإعدادات المدعومة.
     */
 private const GROUPS = [
    'general'  => GeneralSettings::class,
    'store'    => StoreSettings::class,
    'tax'      => TaxSettings::class,
    'shipping' => ShippingSettings::class,
    'payment'  => PaymentSettings::class,
    'email'    => EmailSettings::class,
    'security' => SecuritySettings::class,
    // ═══ جديد ═══
    'delivery' => \App\Settings\DeliverySettings::class,
    'agent'    => \App\Settings\AgentSettings::class,
    'branch'   => \App\Settings\BranchSettings::class,
];

    /**
     * الحصول على جميع الإعدادات (مع كاش).
     */
    public function getAll(): array
    {
        return Cache::remember('all_settings', self::CACHE_TTL, function () {
            $settings = [];
            foreach (self::GROUPS as $group => $class) {
                $settings[$group] = app($class)->toArray();
            }
            return $settings;
        });
    }

    /**
     * الحصول على إعدادات مجموعة محددة (مع كاش).
     */
    public function getGroup(string $group): array
    {
        $this->validateGroup($group);

        return Cache::remember("settings_{$group}", self::CACHE_TTL, function () use ($group) {
            $class = self::GROUPS[$group];
            return app($class)->toArray();
        });
    }

    /**
     * الحصول على قيمة إعداد واحد.
     */
    public function get(string $group, string $key, $default = null)
    {
        $settings = $this->getGroup($group);
        return $settings[$key] ?? $default;
    }

    /**
     * تحديث إعدادات مجموعة مع تسجيل التغييرات.
     */
    public function update(string $group, array $data, User $user): void
    {
        $this->validateGroup($group);

        $class = self::GROUPS[$group];
        $settings = app($class);

        foreach ($data as $key => $value) {
            // تخطي المفاتيح غير الموجودة
            if (!property_exists($settings, $key)) {
                continue;
            }

            $oldValue = $settings->{$key};
            $newValue = $this->castValue($value, gettype($oldValue));

            // تسجيل التغيير فقط إذا اختلفت القيمة
            if ($oldValue !== $newValue) {
                $this->logChange($key, $oldValue, $newValue, $user);
                $settings->{$key} = $newValue;
            }
        }

        $settings->save();

        // مسح الكاش
        $this->flushCache($group);
    }

    /**
     * اختبار إعدادات البريد الإلكتروني.
     */
    public function testEmail(string $recipient): array
    {
        try {
            Mail::raw('هذا بريد تجريبي من إعدادات منصتك.', function ($message) use ($recipient) {
                $message->to($recipient)
                    ->subject('بريد تجريبي - إعدادات المنصة');
            });

            return [
                'success' => true,
                'message' => 'تم إرسال البريد التجريبي بنجاح',
            ];
        } catch (\Exception $e) {
            \Log::error('Email test failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'فشل إرسال البريد: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * الحصول على سجل تغييرات الإعدادات.
     */
    public function getAuditLog(array $filters = [])
    {
        $query = SettingsAuditLog::with('user');

        if (isset($filters['key'])) {
            $query->byKey($filters['key']);
        }

        if (isset($filters['user_id'])) {
            $query->byUser($filters['user_id']);
        }

        if (isset($filters['days'])) {
            $query->recent($filters['days']);
        }

        return $query->latest()->paginate(50);
    }

    /**
     * الحصول على العملة الافتراضية.
     */
    public function getDefaultCurrency(): ?Currency
    {
        return Cache::remember('default_currency', self::CACHE_TTL, function () {
            return Currency::default()->active()->first()
                ?? Currency::active()->first();
        });
    }

    /**
     * الحصول على معدل الضريبة الافتراضي.
     */
    public function getDefaultTaxRate(): ?TaxRate
    {
        return Cache::remember('default_tax_rate', self::CACHE_TTL, function () {
            return TaxRate::default()->active()->first()
                ?? TaxRate::active()->first();
        });
    }

    /**
     * التحقق من صحة مجموعة الإعدادات.
     */
    private function validateGroup(string $group): void
    {
        if (!isset(self::GROUPS[$group])) {
            throw new \InvalidArgumentException("Invalid settings group: {$group}");
        }
    }

    /**
     * تسجيل تغيير في سجل التدقيق.
     */
    private function logChange(string $key, $oldValue, $newValue, User $user): void
    {
        SettingsAuditLog::create([
            'setting_key' => $key,
            'user_id' => $user->id,
            'old_value' => $this->stringifyValue($oldValue),
            'new_value' => $this->stringifyValue($newValue),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * تحويل القيمة إلى النوع الصحيح.
     */
    private function castValue($value, string $type)
    {
        return match ($type) {
            'boolean' => (bool) $value,
            'integer' => (int) $value,
            'double' => (float) $value,
            'array' => is_array($value) ? $value : json_decode($value, true) ?? [],
            'NULL' => $value === '' ? null : $value,
            default => $value,
        };
    }

    /**
     * تحويل القيمة إلى نص للتخزين في السجل.
     */
    private function stringifyValue($value): string
    {
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value === null) {
            return '';
        }

        return (string) $value;
    }

    /**
     * مسح كاش مجموعة محددة وجميع الإعدادات.
     */
  private function flushCache(string $group): void
{
    // ═══ مجموعة محددة ═══
    Cache::forget("settings_{$group}");
    Cache::forget('all_settings');

    // ═══ العملات والضرائب ═══
    Cache::forget('default_currency');
    Cache::forget('default_tax_rate');

    // ═══ helpers: settings() و settings_group() ═══
    Cache::forget('all_settings_flat_map');
    Cache::forget('all_settings_grouped_map');

    // ═══ AppServiceProvider ═══
    Cache::forget('app.dynamic_settings.v2');
    Cache::forget('navbar_data_v3');

    // ═══ مفاتيح قديمة (احتياط للتوافق) ═══
    Cache::forget('app.dynamic_settings');
    Cache::forget('navbar_data_v2');

    // ═══ مفاتيح فردية قد تكون موجودة ═══
    // إذا استخدمت settings('xyz') قبل التحويل للمفتاح الموحد
    if (function_exists('cache')) {
        $keys = [
            'setting_free_shipping_threshold',
            'setting_site_tagline',
            'setting_site_name',
            'setting_site_logo',
            'setting_site_description',
        ];
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }
}
}