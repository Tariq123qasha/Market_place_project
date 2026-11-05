<?php

namespace App\Console\Commands;

use App\Exceptions\LicenseException;
use App\Services\License\LicenseService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class LicenseCheckCommand extends Command
{
    protected $signature = 'license:check
                            {--fresh : تجاهل الكاش وأعد التحقق من الصفر}
                            {--json : عرض النتيجة بصيغة JSON}';

    protected $description = 'التحقق اليدوي من حالة ترخيص المنصة';

    public function handle(LicenseService $licenseService): int
    {
        $isJson = $this->option('json');
        $skipCache = $this->option('fresh');

        if (!$isJson) {
            $this->newLine();
            $this->info('🔐 التحقق من الترخيص');
            $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->newLine();
        }

        try {
            $result = $licenseService->check($skipCache);

            if ($isJson) {
                $this->line(json_encode($this->formatResult($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return self::SUCCESS;
            }

            $this->displaySuccess($result);
            return self::SUCCESS;

        } catch (LicenseException $e) {
            if ($isJson) {
                $this->line(json_encode([
                    'valid' => false,
                    'type' => $e->getErrorType(),
                    'message' => $e->getMessage(),
                    'context' => $e->getContext(),
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return self::FAILURE;
            }

            $this->displayFailure($e);
            return self::FAILURE;
        }
    }

    protected function displaySuccess(array $result): void
    {
        $status = $result['status'];
        $payload = $result['payload'];
        $expiresAt = $result['expires_at'];
        $daysLeft = $result['days_until_expiry'];

        if ($status === 'active') {
            $this->line('✅ <fg=green;options=bold>الترخيص نشط</>');
        } elseif ($status === 'grace') {
            $this->line('⚠️  <fg=yellow;options=bold>الترخيص في فترة السماح</>');
        } else {
            $this->line('ℹ️  <fg=cyan;options=bold>حالة: ' . $status . '</>');
        }

        $this->newLine();
        $this->line('📋 <options=bold>معلومات الترخيص:</>');
        $this->line("   • الشركة:        <fg=cyan>" . ($payload['customer'] ?? '-') . "</>");
        $this->line("   • البريد:        <fg=cyan>" . ($payload['email'] ?? '-') . "</>");
        $this->line("   • النطاق:        <fg=cyan>" . ($payload['domain'] ?? '-') . "</>");
        $this->line("   • معرّف الترخيص: <fg=cyan>" . ($payload['license_id'] ?? '-') . "</>");

        $this->newLine();
        $this->line('📅 <options=bold>التواريخ:</>');
        $this->line("   • تاريخ الإصدار: <fg=cyan>" . $this->formatDate($payload['issued_at'] ?? null) . "</>");
        $this->line("   • ينتهي في:      <fg=cyan>" . $expiresAt->format('Y-m-d H:i') . "</>");

        if ($result['grace_period_ends_at']) {
            $this->line("   • نهاية السماح:  <fg=cyan>" . $result['grace_period_ends_at']->format('Y-m-d H:i') . "</>");
        }

        $this->newLine();
        $this->line('⏰ <options=bold>الوقت المتبقي:</>');

        if ($daysLeft > 90) {
            $this->line("   <fg=green;options=bold>{$daysLeft} يوم</> (لا مشكلة)");
        } elseif ($daysLeft > 30) {
            $this->line("   <fg=cyan;options=bold>{$daysLeft} يوم</> (طبيعي)");
        } elseif ($daysLeft > 7) {
            $this->line("   <fg=yellow;options=bold>{$daysLeft} يوم</> (يستحسن التجديد)");
        } elseif ($daysLeft > 0) {
            $this->line("   <fg=red;options=bold>{$daysLeft} يوم</> (يجب التجديد عاجلاً!)");
        } else {
            $this->line("   <fg=red;options=bold>منتهي</>");
        }

        if ($status === 'grace') {
            $this->newLine();
            $this->line('⚠️  <fg=yellow;options=bold>تنبيه: الترخيص منتهي لكن ما زال ضمن فترة السماح.</>');
            $this->line('   <fg=yellow>يُرجى التجديد فوراً لتفادي إقفال المنصة.</>');
        }

        $this->newLine();
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->line('✅ الترخيص صالح — المنصة تعمل بشكل طبيعي.');
        $this->newLine();
    }

    protected function displayFailure(LicenseException $e): void
    {
        $type = $e->getErrorType();

        $title = match ($type) {
            LicenseException::MISSING_KEY => '❌ مفتاح الترخيص مفقود',
            LicenseException::INVALID_KEY,
            LicenseException::INVALID_SIGNATURE,
            LicenseException::CORRUPTED => '❌ الترخيص غير صالح',
            LicenseException::DOMAIN_MISMATCH => '❌ النطاق غير مطابق',
            LicenseException::EXPIRED,
            LicenseException::GRACE_PERIOD_ENDED => '❌ الترخيص منتهي',
            default => '❌ خطأ في الترخيص',
        };

        $this->line("<fg=red;options=bold>{$title}</>");
        $this->newLine();
        $this->line('السبب: <fg=red>' . $e->getMessage() . '</>');

        $context = $e->getContext();
        if (!empty($context)) {
            $this->newLine();
            $this->line('📋 <options=bold>التفاصيل:</>');
            foreach ($context as $key => $value) {
                $label = match ($key) {
                    'licensed_domain' => 'النطاق المسجّل',
                    'current_domain' => 'النطاق الحالي',
                    'expired_since' => 'تاريخ الانتهاء',
                    'grace_period_ended' => 'نهاية السماح',
                    'days_expired' => 'أيام منذ الانتهاء',
                    default => $key,
                };
                $displayValue = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
                $this->line("   • {$label}: <fg=yellow>{$displayValue}</>");
            }
        }

        $this->newLine();
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->newLine();
        $this->line('📞 للدعم الفني:');
        $this->line('   ' . config('license.support.email', 'support@your-platform.com'));

        $this->newLine();
    }

    protected function formatResult(array $result): array
    {
        return [
            'valid' => $result['valid'],
            'status' => $result['status'],
            'customer' => $result['payload']['customer'] ?? null,
            'email' => $result['payload']['email'] ?? null,
            'domain' => $result['payload']['domain'] ?? null,
            'license_id' => $result['payload']['license_id'] ?? null,
            'issued_at' => $result['payload']['issued_at'] ?? null,
            'expires_at' => $result['expires_at']->toIso8601String(),
            'grace_period_ends_at' => $result['grace_period_ends_at']?->toIso8601String(),
            'days_until_expiry' => $result['days_until_expiry'],
            'in_grace_period' => $result['in_grace_period'],
        ];
    }

    protected function formatDate(?string $date): string
    {
        if (!$date) return '-';
        try {
            return Carbon::parse($date)->format('Y-m-d H:i');
        } catch (\Exception $e) {
            return $date;
        }
    }
}
