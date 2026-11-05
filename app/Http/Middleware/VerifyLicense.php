<?php

namespace App\Http\Middleware;

use App\Exceptions\LicenseException;
use App\Services\License\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyLicense
{
    /**
     * المسارات المستثناة من التحقق.
     * ⚠️ يجب أن تكون دقيقة جداً — لا تفتح ثغرة.
     */
    protected array $except = [
        // صفحة عرض حالة الترخيص
        'license',
        'license/*',

        // Assets (ضرورية لعرض صفحة الخطأ)
        'build/*',
        'storage/*',
        'uploads/*',
        'products_images/*',
        'avatars/*',
        'css/*',
        'js/*',
        'images/*',
        'fonts/*',
        'favicon.ico',
        'robots.txt',

        // Webhooks (تحتاج الرد)
        'payment/webhook/*',

        // Health check
        'up',
    ];

    /**
     * المسارات التي تريد رد JSON.
     */
    protected array $jsonPaths = [
        'api/*',
    ];

    public function __construct(
        protected LicenseService $licenseService
    ) {}

    /**
     * تنفيذ Middleware.
     */
   /**
 * تنفيذ Middleware.
 */
public function handle(Request $request, Closure $next): Response
{
    // 1) استثناء المسارات المسموحة
    if ($this->isExcepted($request)) {
        return $next($request);
    }

    // 2) التحقق من الترخيص
    try {
        $result = $this->licenseService->check();

        // ✅ تحقق من صحة النتيجة (حتى لو جاءت من الكاش)
        if (!($result['valid'] ?? false)) {
            // الكاش يحتوي فشل — نعيد رمي الاستثناء
            $type = $result['status'] ?? LicenseException::INVALID_KEY;
            $message = $result['message'] ?? 'الترخيص غير صالح';
            $context = $result['context'] ?? [];

            throw new LicenseException($type, $message, $context);
        }

        // 3) في فترة السماح → تسجيل تحذير
        if (($result['status'] ?? null) === 'grace') {
            $this->logWarning('License in grace period', [
                'expires_at' => $result['expires_at']->toIso8601String(),
                'days_until_expiry' => $result['days_until_expiry'],
            ]);
        }

        // 4) إضافة معلومات الترخيص للـ Request
        $request->attributes->set('license', $result);

        return $next($request);

    } catch (LicenseException $e) {
        // 5) عند الفشل → إقفال الموقع
        return $this->handleFailure($request, $e);
    }
}

    /**
     * هل المسار مستثنى؟
     */
    protected function isExcepted(Request $request): bool
    {
        // من الإعدادات الأساسية
        if ($request->is(...$this->except)) {
            return true;
        }

        // من الإعدادات الإضافية
        $additional = config('license.additional_except_paths', []);
        if (!empty($additional) && $request->is(...$additional)) {
            return true;
        }

        return false;
    }

    /**
     * هل الطلب يريد JSON؟
     */
    protected function expectsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is(...$this->jsonPaths);
    }

    /**
     * معالجة فشل الترخيص.
     */
    protected function handleFailure(Request $request, LicenseException $e): Response
    {
        $type = $e->getErrorType();

        // 1) الطلبات التي تريد JSON
        if ($this->expectsJson($request)) {
            return response()->json([
                'error' => 'license_error',
                'type' => $type,
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ], 503);
        }

        // 2) عرض صفحة الخطأ المناسبة
        $view = $this->resolveErrorView($type);

        return response()->view($view, [
            'error' => $e,
            'type' => $type,
            'message' => $e->getMessage(),
            'context' => $e->getContext(),
        ], 503);
    }

    /**
     * تحديد صفحة الخطأ المناسبة.
     */
    protected function resolveErrorView(string $type): string
    {
        return match ($type) {
            LicenseException::DOMAIN_MISMATCH => 'license.domain-mismatch',
            LicenseException::MISSING_KEY => 'license.missing',
            LicenseException::INVALID_KEY,
            LicenseException::INVALID_SIGNATURE,
            LicenseException::CORRUPTED => 'license.invalid',
            LicenseException::EXPIRED,
            LicenseException::GRACE_PERIOD_ENDED => 'license.expired',
            default => 'license.invalid',
        };
    }

    /**
     * تسجيل تحذير (بدون إفشال الطلب).
     */
    protected function logWarning(string $message, array $context = []): void
    {
        try {
            Log::channel(config('license.log_channel', 'stack'))
                ->warning($message, $context);
        } catch (\Exception $e) {
            // تجاهل أي خطأ في التسجيل
        }
    }
}
