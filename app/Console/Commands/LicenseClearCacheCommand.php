<?php

namespace App\Console\Commands;

use App\Services\License\LicenseService;
use Illuminate\Console\Command;

class LicenseClearCacheCommand extends Command
{
    protected $signature = 'license:clear-cache {--force : عدم طلب التأكيد}';

    protected $description = 'مسح كاش الترخيص (يُستخدم بعد تحديث المفتاح)';

    public function handle(LicenseService $licenseService): int
    {
        if (!$this->option('force') && !$this->confirm('هل تريد مسح كاش الترخيص؟', true)) {
            $this->warn('تم الإلغاء.');
            return self::SUCCESS;
        }

        // مسح الكاش عبر الخدمة
        $licenseService->clearCache();

        $this->newLine();
        $this->info('✅ تم مسح كاش الترخيص بنجاح.');
        $this->line('💡 يمكنك الآن التحقق من جديد عبر: <fg=cyan>php artisan license:check</>');
        $this->newLine();

        return self::SUCCESS;
    }
}
