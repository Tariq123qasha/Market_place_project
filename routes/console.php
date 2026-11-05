<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Console\Commands\SyncShipmentTracking;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\Delivery\CleanupOldLocationsJob;
use App\Jobs\Delivery\ExpireDeliveryOffersJob;
use App\Jobs\Delivery\EscalateUnassignedTasksJob;
use App\Jobs\Delivery\CalculateMonthlyPerformanceJob;
use App\Jobs\Delivery\NotifyExpiringDocumentsJob;

Schedule::command('advertisements:expire')->hourly();
Schedule::command('promotions:process-scheduled')->everyFiveMinutes();

Artisan::command('shipments:sync-tracking', function () {
    $this->call(SyncShipmentTracking::class);
})->describe('مزامنة تتبع الشحنات')->hourly();
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('reviews:send-reminders')->dailyAt('10:30');


Schedule::command('notifications:cleanup')->daily();

Artisan::command('wishlist:check-prices', function () {
    $this->call(CheckWishlistPriceChanges::class);
})->describe('فحص تغيرات أسعار المفضلة')->daily();

// إغلاق التذاكر غير النشطة يومياً
Schedule::command('tickets:auto-close-inactive')->daily();

// تنبيه التذاكر المتأخرة كل ساعة
Schedule::command('tickets:notify-late')->hourly();

// تنظيف التذاكر القديمة أسبوعياً
Schedule::command('tickets:cleanup-old')->weekly();

// إعادة تعيين حالات الموظفين كل 6 ساعات
Schedule::command('tickets:reset-agent-statuses')->everySixHours();
Schedule::command('returns:auto-close-inactive')->daily();
Schedule::command('returns:auto-approve-stale')->everyFiveMinutes();
Schedule::command('returns:auto-cancel-unshipped')->everySixHours();

Schedule::command('orders:auto-cancel-pending')->everyFiveMinutes();

Schedule::command('wallet:release-pending-earnings')->hourly();


// تحصيل رسوم الاشتراكات يومياً
Schedule::command('commissions:collect-subscription-fees')->daily();

// تعطيل هياكل العمولات المنتهية كل 6 ساعات
Schedule::command('commissions:expire-structures')->everySixHours();

// تجميع بيانات المبيعات اليومية (لليوم السابق) كل يوم في 00:30
Schedule::command('reports:aggregate-daily-sales')->dailyAt('00:30');

// توليد التقارير المجدولة كل ساعة
Schedule::command('reports:generate-scheduled')->hourly();
// ============================================================================
// 🔐 License Scheduled Tasks
// ============================================================================

// فحص يومي للترخيص وإرسال التنبيهات (9 صباحاً)
Schedule::command('license:notify-expiring')
    ->dailyAt('09:00')
    ->description('إرسال تنبيهات انتهاء الترخيص');

// فحص دوري (كل 6 ساعات) لتجنب تأخير التنبيهات
Schedule::command('license:notify-expiring')
    ->everySixHours()
    ->description('فحص دوري للترخيص');// ============================================================================
// 🔐 License Scheduled Tasks
// ============================================================================

// فحص يومي للترخيص وإرسال التنبيهات (9 صباحاً)
Schedule::command('license:notify-expiring')
    ->dailyAt('09:00')
    ->description('إرسال تنبيهات انتهاء الترخيص');

// فحص دوري (كل 6 ساعات) لتجنب تأخير التنبيهات
Schedule::command('license:notify-expiring')
    ->everySixHours()
    ->description('فحص دوري للترخيص'
    );
    

// ═══════════════════════════════════════════════════════════════
// Stage 18 — Delivery Scheduled Tasks
// ═══════════════════════════════════════════════════════════════

// انتهاء العروض (كل دقيقة — حرج!)
Schedule::job(new ExpireDeliveryOffersJob())
    ->everyMinute()
    ->name('delivery:expire-offers')
    ->withoutOverlapping();

// تصعيد المهام العالقة (كل 5 دقائق)
Schedule::job(new EscalateUnassignedTasksJob())
    ->everyFiveMinutes()
    ->name('delivery:escalate-unassigned')
    ->withoutOverlapping();

// تحرير العمولات المعلقة (يومياً 02:00)
Schedule::command('delivery:release-held-commissions')
    ->dailyAt('02:00')
    ->name('delivery:release-commissions')
    ->withoutOverlapping();

// الأداء اليومي (يومياً 00:30)
Schedule::command('delivery:aggregate-daily-performance')
    ->dailyAt('00:30')
    ->name('delivery:aggregate-performance')
    ->withoutOverlapping();

// الأداء الشهري (أول يوم من كل شهر 03:00)
Schedule::job(new CalculateMonthlyPerformanceJob())
    ->monthlyOn(1, '03:00')
    ->name('delivery:monthly-performance')
    ->withoutOverlapping();

// تنظيف سجلات GPS (أسبوعياً — الأحد 04:00)
Schedule::job(new CleanupOldLocationsJob())
    ->weeklyOn(0, '04:00')
    ->name('delivery:cleanup-locations')
    ->withoutOverlapping();

// تنبيه الوثائق المنتهية (يومياً 08:00)
Schedule::job(new NotifyExpiringDocumentsJob())
    ->dailyAt('08:00')
    ->name('delivery:notify-expiring')
    ->withoutOverlapping();

use App\Jobs\Delivery\CheckAgentProximityJob;

// ═══════════════════════════════════════════════════════════════
// ✅ Stage 5: فحص القرب كل دقيقة
// ═══════════════════════════════════════════════════════════════
Schedule::job(new CheckAgentProximityJob())
    ->everyMinute()
    ->name('delivery:check-proximity')
    ->withoutOverlapping(5)
    ->onOneServer()
    ->description('فحص قرب المندوبين وإرسال الإشعارات');

// ═══════════════════════════════════════════════════════════════
// ✅ إغلاق الورديات المتروكة تلقائياً
// ═══════════════════════════════════════════════════════════════
Schedule::command('shifts:close-stale --hours=16')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/shifts-autoclose.log'));