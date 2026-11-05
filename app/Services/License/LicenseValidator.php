<?php

namespace App\Services\License;

use App\Exceptions\LicenseException;
use Carbon\Carbon;

class LicenseValidator
{
    /**
     * نتيجة التحقق الأخيرة.
     */
    protected array $lastResult = [];

    public function __construct(
        protected LicenseSigner $signer
    ) {}

    /**
     * التحقق الكامل من الترخيص.
     *
     * @throws LicenseException
     */
 public function validate(?string $licenseKey, ?string $currentDomain = null): array
    {
        // 1) التحقق من وجود المفتاح
        if (empty($licenseKey)) {
            throw new LicenseException(LicenseException::MISSING_KEY);
        }

        // 2) فك التشفير والتحقق من التوقيع
        try {
            $payload = $this->signer->verify($licenseKey);
        } catch (\Exception $e) {
            throw new LicenseException(
                LicenseException::INVALID_SIGNATURE,
                'فشل التحقق من التوقيع الرقمي: ' . $e->getMessage()
            );
        }

        // 3) التحقق من الحقول الأساسية
        $this->validateRequiredFields($payload);

        // 4) التحقق من النطاق
        $currentDomain = $currentDomain ?: request()->getHost();
        $this->validateDomain($payload, $currentDomain);

        // 5) التحقق من التواريخ
        $this->validateDates($payload);

        // 6) النتيجة النهائية
        $result = [
            'valid' => true,
            'status' => $this->determineStatus($payload),
            'payload' => $payload,
            'expires_at' => Carbon::parse($payload['expires_at']),
            'grace_period_ends_at' => isset($payload['grace_period_ends_at'])
                ? Carbon::parse($payload['grace_period_ends_at'])
                : null,
            'days_until_expiry' => $this->calculateDaysUntilExpiry($payload),
            'in_grace_period' => $this->isInGracePeriod($payload),
        ];

        $this->lastResult = $result;

        return $result;
    }

    /**
     * التحقق من الحقول الإلزامية.
     */
    protected function validateRequiredFields(array $payload): void
    {
        $required = ['customer', 'domain', 'expires_at'];
        foreach ($required as $field) {
            if (empty($payload[$field])) {
                throw new LicenseException(
                    LicenseException::CORRUPTED,
                    "الحقل الإلزامي '{$field}' مفقود في الترخيص."
                );
            }
        }
    }

    /**
     * التحقق من تطابق النطاق.
     */
    protected function validateDomain(array $payload, string $currentDomain): void
    {
        if (!config('license.enforce_domain', true)) {
            return;
        }

        // السماح بـ localhost إذا كان الإعداد مفعّلاً
        if (config('license.allow_localhost', false)) {
            $whitelist = config('license.localhost_whitelist', ['localhost', '127.0.0.1', '::1']);
            if (in_array($currentDomain, $whitelist)) {
                return;
            }
        }

        $licenseDomain = strtolower(trim($payload['domain']));
        $currentDomain = strtolower(trim($currentDomain));

        // إزالة www
        if (config('license.strip_www', true)) {
            $licenseDomain = preg_replace('/^www\./', '', $licenseDomain);
            $currentDomain = preg_replace('/^www\./', '', $currentDomain);
        }

        // مطابقة دقيقة
        if ($licenseDomain === $currentDomain) {
            return;
        }

        // مطابقة النطاقات الفرعية
        if (config('license.allow_subdomains', false)) {
            if (str_ends_with($currentDomain, '.' . $licenseDomain)) {
                return;
            }
        }

        throw new LicenseException(
            LicenseException::DOMAIN_MISMATCH,
            "هذا الترخيص مسجّل للنطاق '{$payload['domain']}' لكنك تستخدم '{$currentDomain}'.",
            [
                'licensed_domain' => $payload['domain'],
                'current_domain' => $currentDomain,
            ]
        );
    }

    /**
     * التحقق من التواريخ.
     */
    protected function validateDates(array $payload): void
    {
        $now = Carbon::now();
        $expiresAt = Carbon::parse($payload['expires_at']);

        // إذا لم ينتهِ بعد → صالح
        if ($now->lessThanOrEqualTo($expiresAt)) {
            return;
        }

        // انتهى → التحقق من فترة السماح
        $gracePeriodEndsAt = isset($payload['grace_period_ends_at'])
            ? Carbon::parse($payload['grace_period_ends_at'])
            : $expiresAt->copy()->addDays(config('license.grace_period_days', 7));

        // إذا لم تنتهِ فترة السماح → مقبول مع تحذير
        if ($now->lessThanOrEqualTo($gracePeriodEndsAt)) {
            return;
        }

        // انتهت فترة السماح → رفض
        $daysExpired = $now->diffInDays($expiresAt);

        throw new LicenseException(
            LicenseException::GRACE_PERIOD_ENDED,
            "انتهت صلاحية الترخيص منذ {$daysExpired} يوم.",
            [
                'expired_since' => $expiresAt->toIso8601String(),
                'grace_period_ended' => $gracePeriodEndsAt->toIso8601String(),
                'days_expired' => $daysExpired,
                'customer' => $payload['customer'] ?? null,
            ]
        );
    }

    /**
     * تحديد حالة الترخيص الحالية.
     */
    protected function determineStatus(array $payload): string
    {
        $now = Carbon::now();
        $expiresAt = Carbon::parse($payload['expires_at']);

        if ($now->lessThanOrEqualTo($expiresAt)) {
            return 'active';
        }

        $gracePeriodEndsAt = isset($payload['grace_period_ends_at'])
            ? Carbon::parse($payload['grace_period_ends_at'])
            : $expiresAt->copy()->addDays(config('license.grace_period_days', 7));

        if ($now->lessThanOrEqualTo($gracePeriodEndsAt)) {
            return 'grace';
        }

        return 'expired';
    }

    /**
     * هل الترخيص في فترة السماح؟
     */
    protected function isInGracePeriod(array $payload): bool
    {
        return $this->determineStatus($payload) === 'grace';
    }

    /**
     * حساب عدد الأيام المتبقية.
     */
    protected function calculateDaysUntilExpiry(array $payload): int
    {
        $now = Carbon::now();
        $expiresAt = Carbon::parse($payload['expires_at']);

        if ($now->greaterThan($expiresAt)) {
            return 0;
        }

        return (int) $now->diffInDays($expiresAt);
    }

    /**
     * الحصول على نتيجة التحقق الأخيرة.
     */
    public function getLastResult(): array
    {
        return $this->lastResult;
    }
}
