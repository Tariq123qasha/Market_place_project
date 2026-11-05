<?php

namespace App\Console\Commands;

use App\Notifications\LicenseExpiringNotification;
use App\Services\License\LicenseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class LicenseNotifyExpiringCommand extends Command
{
    protected $signature = 'license:notify-expiring
                            {--force : تجاهل فحص التكرار}
                            {--type= : فرض نوع إشعار معين (اختبار)}';

    protected $description = 'إرسال تنبيهات آلية للمشرف قبل انتهاء الترخيص';

    public function handle(LicenseService $licenseService): int
    {
        $this->info('🔔 فحص حالة الترخيص لإرسال التنبيهات...');
        $this->newLine();

        // 1) جلب معلومات الترخيص
        try {
            $info = $licenseService->getInfo();
        } catch (\Exception $e) {
            $this->error('❌ فشل قراءة الترخيص: ' . $e->getMessage());
            return self::FAILURE;
        }

        // 2) التحقق من وجود الترخيص
        if (!($info['valid'] ?? false)) {
            $this->handleFailure($info);
            return self::SUCCESS;
        }

        // 3) فحص الحالة
        $status = $info['status'] ?? 'unknown';
        $daysLeft = $info['days_until_expiry'] ?? 0;

        $this->line('📋 الحالة الحالية:');
        $this->line("   • الحالة: " . $status);
        $this->line("   • الأيام المتبقية: " . $daysLeft);
        $this->line("   • الشركة: " . ($info['customer'] ?? '-'));
        $this->newLine();

        // 4) فحص فترة السماح
        if ($status === 'grace' && config('license.notify_on_grace_period', true)) {
            $sent = $this->sendNotification('grace', 0, $info);
            if ($sent) {
                $this->info('✅ تم إرسال تنبيه فترة السماح.');
            } else {
                $this->line('   ℹ️  تم إرسال تنبيه فترة السماح مسبقاً.');
            }
            return self::SUCCESS;
        }

        // 5) فحص عتبات الأيام المتبقية
        $thresholds = config('license.notify_thresholds', [60, 30, 15, 7, 3, 1]);
        $sent = false;

        foreach ($thresholds as $threshold) {
            if ($daysLeft === $threshold || ($this->option('type') && $this->option('type') !== 'auto')) {
                $type = $this->determineType($threshold, $daysLeft);
                $sent = $this->sendNotification($type, $daysLeft, $info, $this->option('force'));

                if ($sent) {
                    $this->info("✅ تم إرسال تنبيه ({$type}) - {$daysLeft} يوم.");
                } else {
                    $this->line("   ℹ️  تم إرسال تنبيه {$daysLeft} يوم مسبقاً.");
                }
                break;
            }
        }

        if (!$sent) {
            $this->line('   ℹ️  لا يوجد عتبة تنبيه مطابقة حالياً.');
        }

        $this->newLine();

        return self::SUCCESS;
    }

    /**
     * تحديد نوع التنبيه حسب عدد الأيام.
     */
    protected function determineType(int $threshold, int $daysLeft): string
    {
        if ($daysLeft >= 15) {
            return 'expiring_soon';
        }
        if ($daysLeft > 1 && $daysLeft <= 14) {
            return 'urgent';
        }
        if ($daysLeft === 1) {
            return 'final';
        }

        return 'expiring_soon';
    }

    /**
     * إرسال التنبيه (بريد + إشعار داخلي).
     */
    protected function sendNotification(string $type, int $days, array $info, bool $force = false): bool
    {
        $cacheKey = "license_notification_{$type}_{$days}_" . now()->format('Y-m-d');

        if (!$force && Cache::has($cacheKey)) {
            return false;
        }

        $sent = false;

        // 1) إرسال بريد للمستلمين المحددين
        $recipients = $this->getRecipients($info);

        if (!empty($recipients)) {
            try {
                Notification::route('mail', $recipients)
                    ->notify(new LicenseExpiringNotification(
                        type: $type,
                        title: 'تنبيه الترخيص',
                        daysLeft: $days,
                        info: $info
                    ));

                $this->line('   📧 تم إرسال بريد إلى: ' . implode(', ', $recipients));
                $sent = true;

            } catch (\Exception $e) {
                $this->error('   ❌ فشل إرسال البريد: ' . $e->getMessage());
            }
        }

        // 2) إرسال إشعار داخلي للأدمن (super_admin + admin)
        try {
            $admins = \App\Models\User::whereIn('user_type', ['super_admin', 'admin'])
                ->where('status', 'active')
                ->get();

            $internalCount = 0;
            foreach ($admins as $admin) {
                $admin->notify(new LicenseExpiringNotification(
                    type: $type,
                    title: 'تنبيه الترخيص',
                    daysLeft: $days,
                    info: $info
                ));
                $internalCount++;
            }

            if ($internalCount > 0) {
                $this->line("   🔔 تم إرسال إشعار داخلي إلى {$internalCount} مشرف");
                $sent = true;
            }

        } catch (\Exception $e) {
            $this->error('   ❌ فشل الإرسال الداخلي: ' . $e->getMessage());
        }

        // تسجيل الإرسال لمنع التكرار
        if ($sent) {
            Cache::put(
                $cacheKey,
                now()->toIso8601String(),
                now()->addHours((int) config('license.notification_cooldown_hours', 24))
            );
        }

        return $sent;
    }

    /**
     * تحديد المستلمين.
     */
    protected function getRecipients(array $info): array
    {
        $recipients = [];

        // 1) بريد المشرف الأساسي
        $adminEmail = config('license.notify_admin_email');
        if ($adminEmail) {
            $recipients[] = $adminEmail;
        }

        // 2) بريد ثانوي (CC)
        $secondaryEmail = config('license.notify_secondary_email');
        if ($secondaryEmail) {
            $recipients[] = $secondaryEmail;
        }

        // 3) بريد العميل (إذا مُفعّل)
        if (config('license.notify_customer', true) && !empty($info['email'])) {
            $recipients[] = $info['email'];
        }

        return array_values(array_unique(array_filter($recipients)));
    }

    /**
     * معالجة حالة الفشل (ترخيص غير صالح).
     */
    protected function handleFailure(array $info): void
    {
        $this->warn('⚠️  الترخيص غير صالح حالياً.');
        $this->line('   • السبب: ' . ($info['status'] ?? 'غير معروف'));

        if (!config('license.notify_on_failure', true)) {
            return;
        }

        $status = $info['status'] ?? 'unknown';
        $cacheKey = "license_failure_notification_{$status}_" . now()->format('Y-m-d');

        if (Cache::has($cacheKey)) {
            $this->line('   ℹ️  تم إرسال تنبيه الفشل مسبقاً اليوم.');
            return;
        }

        // 1) بريد
        $recipients = $this->getRecipients($info);
        if (!empty($recipients)) {
            try {
                Notification::route('mail', $recipients)
                    ->notify(new LicenseExpiringNotification(
                        type: 'expired',
                        title: 'مشكلة في الترخيص',
                        daysLeft: 0,
                        info: array_merge($info, [
                            'custom_message' => $info['message'] ?? 'الترخيص غير صالح',
                        ])
                    ));

                $this->line('   📧 تم إرسال بريد الفشل.');
            } catch (\Exception $e) {
                $this->error('   ❌ فشل البريد: ' . $e->getMessage());
            }
        }

        // 2) إشعار داخلي
        try {
            $admins = \App\Models\User::whereIn('user_type', ['super_admin', 'admin'])
                ->where('status', 'active')
                ->get();

            foreach ($admins as $admin) {
                $admin->notify(new LicenseExpiringNotification(
                    type: 'expired',
                    title: 'مشكلة في الترخيص',
                    daysLeft: 0,
                    info: array_merge($info, [
                        'custom_message' => $info['message'] ?? 'الترخيص غير صالح',
                    ])
                ));
            }

            $this->line('   🔔 تم إرسال إشعار داخلي للمشرفين.');
        } catch (\Exception $e) {
            $this->error('   ❌ فشل الإشعار الداخلي: ' . $e->getMessage());
        }

        Cache::put($cacheKey, now(), now()->addDay());
        $this->info('   ✅ تم إرسال تنبيه الفشل.');
    }
}
