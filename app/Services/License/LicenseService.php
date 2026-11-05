<?php

namespace App\Services\License;

use App\Exceptions\LicenseException;
use App\Models\LicenseInfo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LicenseService
{
    /**
     * بادئة مفتاح الكاش (سيُضاف إليها hash المفتاح).
     */
    protected const CACHE_KEY_PREFIX = 'app_license_status_v3_';

    public function __construct(
        protected LicenseValidator $validator,
        protected LicenseSigner $signer
    ) {}

    /**
     * جلب مفتاح الترخيص من .env.
     */
   /**
 * جلب مفتاح الترخيص من config (بعد تحميله من .env).
 */
/**
 * جلب مفتاح الترخيص.
 * يحاول من config أولاً، ثم من ملف .env مباشرة (للأمان في Termux).
 */
/**
 * جلب مفتاح الترخيص.
 * الأولوية:
 *   1. قاعدة البيانات (license_info)
 *   2. config/license.php (من .env)
 *   3. قراءة مباشرة من ملف .env (احتياطي)
 */
public function getKey(): ?string
{
    // 1) محاولة القراءة من قاعدة البيانات
    try {
        $info = LicenseInfo::current();
        if ($info && !empty($info->license_key)) {
            return $info->license_key;
        }
    } catch (\Exception $e) {
        // الجدول قد لا يكون موجوداً بعد — تجاهل
    }

    // 2) احتياطي: من config
    $configKey = config('license.license_key');
    if (!empty($configKey)) {
        return $configKey;
    }

    // 3) احتياطي أخير: من .env مباشرة
    return $this->readKeyFromEnvFile();
}

/**
 * حفظ مفتاح جديد في قاعدة البيانات.
 *
 * @throws LicenseException
 */
public function setKey(string $newKey): array
{
    $newKey = trim($newKey);

    if (empty($newKey)) {
        throw new LicenseException(
            LicenseException::MISSING_KEY,
            'المفتاح المُدخَل فارغ.'
        );
    }

    // 1) التحقق من صحة المفتاح أولاً
    $result = $this->validator->validate($newKey);

    // 2) حفظ في قاعدة البيانات
    try {
        $info = LicenseInfo::current();

        $data = [
            'license_key' => $newKey,
            'license_hash' => hash('sha256', $newKey),
            'customer_name' => $result['payload']['customer'] ?? null,
            'customer_email' => $result['payload']['email'] ?? null,
            'domain' => $result['payload']['domain'] ?? null,
            'issued_at' => $result['payload']['issued_at'] ?? null,
            'expires_at' => $result['expires_at'],
            'grace_period_ends_at' => $result['grace_period_ends_at'],
            'status' => $result['status'],
            'last_verified_at' => now(),
            'cached_payload' => $result['payload'],
        ];

        if ($info) {
            $info->update($data);
        } else {
            LicenseInfo::create($data);
        }
    } catch (\Exception $e) {
        throw new LicenseException(
            LicenseException::CORRUPTED,
            'فشل حفظ المفتاح في قاعدة البيانات: ' . $e->getMessage()
        );
    }

    // 3) مسح الكاش القديم
    $this->clearCache();

    return $result;
}

/**
 * حذف المفتاح من قاعدة البيانات.
 */
public function clearKey(): void
{
    try {
        $info = LicenseInfo::current();
        if ($info) {
            $info->update([
                'license_key' => '',
                'status' => 'unverified',
            ]);
        }
    } catch (\Exception $e) {
        // تجاهل
    }

    $this->clearCache();
}

/**
 * قراءة مفتاح الترخيص مباشرة من ملف .env.
 * هذا حل احتياطي لضمان العمل في جميع البيئات (خاصة Termux).
 */
protected function readKeyFromEnvFile(): ?string
{
    try {
        $envPath = base_path('.env');

        if (!file_exists($envPath)) {
            return null;
        }

        $content = file_get_contents($envPath);

        if ($content === false) {
            return null;
        }

        // البحث عن السطر الذي يبدأ بـ LICENSE_KEY=
        if (preg_match('/^\s*LICENSE_KEY\s*=\s*(.*)$/m', $content, $matches)) {
            $value = trim($matches[1]);

            // إزالة علامات التنصيص إن وُجدت
            $value = trim($value, '"\' ');

            // تجاهل القيم الفارغة
            if ($value === '' || $value === 'null') {
                return null;
            }

            return $value;
        }

        return null;

    } catch (\Exception $e) {
        return null;
    }
}

    /**
     * مفتاح الكاش مرتبط بالمفتاح الحالي.
     * عندما يتغير المفتاح → يتغير الكاش تلقائياً.
     */
    protected function getCacheKey(): string
    {
        $licenseKey = $this->getKey() ?? '';
        $hash = hash('sha256', $licenseKey);
        return self::CACHE_KEY_PREFIX . $hash;
    }

    /**
     * هل الترخيص صالح؟ (مع كاش).
     */
    public function isValid(): bool
    {
        try {
            $result = $this->check();
            return $result['valid'] === true;
        } catch (LicenseException $e) {
            return false;
        }
    }

    /**
     * التحقق من الترخيص (مع الكاش).
     *
     * @throws LicenseException
     */
    /**
 * التحقق من الترخيص (مع الكاش).
 *
 * @throws LicenseException
 */
public function check(bool $skipCache = false): array
{
    // إذا كان الكاش مفعل، استرجعه
    if (!$skipCache && $cached = $this->getCachedStatus()) {
        // ✅ إذا كان الكاش فاشلاً → نعيد رمي الاستثناء
        if (!($cached['valid'] ?? false)) {
            $type = $cached['status'] ?? LicenseException::INVALID_KEY;
            $message = $cached['message'] ?? 'الترخيص غير صالح';
            $context = $cached['context'] ?? [];

            throw new LicenseException($type, $message, $context);
        }

        // في فترة السماح → تحقق في كل مرة
        if (($cached['status'] ?? null) === 'grace') {
            return $this->performValidation();
        }

        return $cached;
    }

    return $this->performValidation();
}

    /**
     * إجراء التحقق الفعلي.
     */
    protected function performValidation(): array
    {
        $key = $this->getKey();

        try {
            $result = $this->validator->validate($key);

            // تسجيل النجاح
            if (config('license.log_successful', false)) {
                $this->log('info', 'License validation: OK', [
                    'customer' => $result['payload']['customer'] ?? null,
                    'status' => $result['status'],
                    'expires_at' => $result['expires_at']->toIso8601String(),
                ]);
            }

            // حفظ في الكاش
            $this->cacheStatus($result);

            // حفظ في قاعدة البيانات
            $this->syncToDatabase($result);

            return $result;

        } catch (LicenseException $e) {
            // تسجيل الفشل
            if (config('license.log_failed', true)) {
                $this->log('warning', 'License validation: FAILED', [
                    'type' => $e->getErrorType(),
                    'message' => $e->getMessage(),
                    'context' => $e->getContext(),
                ]);
            }

            // حفظ الفشل في الكاش
            $this->cacheFailure($e);

            // حفظ الحالة في قاعدة البيانات
            $this->syncFailureToDatabase($e);

            throw $e;
        }
    }

    /**
     * الحصول على الحالة من الكاش.
     */
    protected function getCachedStatus(): ?array
    {
        // ✅ استخدام المفتاح المرتبط بالمفتاح الحالي
        $cacheKey = $this->getCacheKey();
        $cached = Cache::get($cacheKey);

        if (!$cached) {
            return null;
        }

        // ✅ cached_until هو timestamp (int)
        if (isset($cached['cached_until']) && now()->timestamp > (int) $cached['cached_until']) {
            Cache::forget($cacheKey);
            return null;
        }

        // ✅ إعادة بناء Carbon بحذر
        if (isset($cached['result']['expires_at']) && is_string($cached['result']['expires_at'])) {
            $cached['result']['expires_at'] = Carbon::parse($cached['result']['expires_at']);
        }

        if (isset($cached['result']['grace_period_ends_at'])
            && $cached['result']['grace_period_ends_at']
            && is_string($cached['result']['grace_period_ends_at'])) {
            $cached['result']['grace_period_ends_at'] = Carbon::parse($cached['result']['grace_period_ends_at']);
        }

        return $cached['result'] ?? null;
    }

    /**
     * حفظ حالة النجاح في الكاش.
     */
    protected function cacheStatus(array $result): void
    {
        $cacheHours = (int) config('license.cache_hours', 12);

        // في فترة السماح → كاش قصير (ساعة)
        if ($result['status'] === 'grace') {
            $cacheHours = (int) config('license.grace_cache_hours', 1);
        }

        // لا تتجاوز 24 ساعة
        $cacheHours = min($cacheHours, 24);

        // ✅ cached_until كـ timestamp (int)
        $cachedUntil = now()->addHours($cacheHours)->timestamp;

        // ✅ استخدام المفتاح المرتبط
        Cache::put($this->getCacheKey(), [
            'result' => $this->serializeResult($result),
            'cached_until' => $cachedUntil,
        ], $cacheHours * 3600);
    }

    /**
     * حفظ حالة الفشل في الكاش.
     */
    protected function cacheFailure(LicenseException $e): void
    {
        $minutes = (int) config('license.failure_cache_minutes', 5);
        $cachedUntil = now()->addMinutes($minutes)->timestamp;

        // ✅ استخدام المفتاح المرتبط
        Cache::put($this->getCacheKey(), [
            'result' => [
                'valid' => false,
                'status' => $e->getErrorType(),
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ],
            'cached_until' => $cachedUntil,
        ], $minutes * 60);
    }

    /**
     * تحويل النتيجة إلى مصفوفة قابلة للتخزين.
     */
    protected function serializeResult(array $result): array
    {
        return [
            'valid' => $result['valid'],
            'status' => $result['status'],
            'payload' => $result['payload'],
            'expires_at' => $result['expires_at']->toIso8601String(),
            'grace_period_ends_at' => $result['grace_period_ends_at']?->toIso8601String(),
            'days_until_expiry' => $result['days_until_expiry'],
            'in_grace_period' => $result['in_grace_period'],
        ];
    }

    /**
     * مزامنة النجاح مع جدول license_info.
     */
    protected function syncToDatabase(array $result): void
    {
        try {
            $current = LicenseInfo::current();

            $data = [
                'license_key' => $this->getKey(),
                'license_hash' => hash('sha256', (string) $this->getKey()),
                'customer_name' => $result['payload']['customer'] ?? null,
                'customer_email' => $result['payload']['email'] ?? null,
                'domain' => $result['payload']['domain'] ?? null,
                'issued_at' => $result['payload']['issued_at'] ?? null,
                'expires_at' => $result['expires_at'],
                'grace_period_ends_at' => $result['grace_period_ends_at'],
                'status' => $result['status'],
                'last_verified_at' => now(),
                'cached_payload' => $result['payload'],
            ];

            if ($current) {
                $current->update($data);
            } else {
                LicenseInfo::create($data);
            }
        } catch (\Exception $e) {
            $this->log('error', 'Failed to sync LicenseInfo: ' . $e->getMessage());
        }
    }

    /**
     * مزامنة الفشل مع جدول license_info.
     */
    protected function syncFailureToDatabase(LicenseException $e): void
    {
        try {
            $info = LicenseInfo::current();

            if ($info) {
                $info->update([
                    'status' => $e->getErrorType(),
                    'last_verified_at' => now(),
                ]);
            } else {
                LicenseInfo::create([
                    'license_key' => $this->getKey() ?? '',
                    'status' => $e->getErrorType(),
                    'last_verified_at' => now(),
                ]);
            }
        } catch (\Exception $ex) {
            // تجاهل
        }
    }

    /**
     * مسح الكاش.
     */
    public function clearCache(): void
    {
        // ✅ مسح الكاش الحالي
        Cache::forget($this->getCacheKey());

        // ✅ مسح أي كاش قديم (احتياط)
        Cache::forget('app_license_status');
        Cache::forget('app_license_status_v2');
    }

    /**
     * معلومات مختصرة لعرضها في الواجهة.
     */
    public function getInfo(): array
    {
        try {
            $result = $this->check();

            return [
                'valid' => true,
                'status' => $result['status'],
                'customer' => $result['payload']['customer'] ?? null,
                'email' => $result['payload']['email'] ?? null,
                'domain' => $result['payload']['domain'] ?? null,
                'issued_at' => $result['payload']['issued_at'] ?? null,
                'expires_at' => $result['expires_at']->format('Y-m-d'),
                'days_until_expiry' => $result['days_until_expiry'],
                'in_grace_period' => $result['in_grace_period'],
                'license_id' => $result['payload']['license_id'] ?? null,
                'version' => $result['payload']['version'] ?? null,
            ];
        } catch (LicenseException $e) {
            return [
                'valid' => false,
                'status' => $e->getErrorType(),
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ];
        }
    }

    /**
     * هل الترخيص قريب من الانتهاء؟
     */
    public function isExpiringSoon(?int $days = null): bool
    {
        $days = $days ?? (int) config('license.warn_before_days', 30);

        try {
            $result = $this->check();
            return $result['days_until_expiry'] <= $days && $result['days_until_expiry'] > 0;
        } catch (LicenseException $e) {
            return false;
        }
    }

    /**
     * تسجيل موحّد.
     */
    protected function log(string $level, string $message, array $context = []): void
    {
        $channel = config('license.log_channel', 'stack');

        try {
            Log::channel($channel)->{$level}($message, $context);
        } catch (\Exception $e) {
            Log::{$level}($message, $context);
        }
    }
}