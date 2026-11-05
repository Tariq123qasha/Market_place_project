<?php

namespace App\Console\Commands;

use App\Models\Promotion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ProcessScheduledPromotions extends Command
{
    protected $signature = 'promotions:process-scheduled';
    protected $description = 'تفعيل/تعطيل العروض تلقائياً حسب الجدولة';

    public function handle(): int
    {
        // ═══════════════════════════════════════════════════════════
        // 1) تفعيل العروض التي حان وقتها (احترام الإيقاف اليدوي)
        // ═══════════════════════════════════════════════════════════
        $activated = Promotion::where('is_active', false)
            ->where('is_manually_disabled', false)   // ✅ لا تلمس ما أوقفه المشرف
            ->where('starts_at', '<=', now())        // بدأ وقتها
            ->where(function ($q) {                  // ✅ لم تنتهِ بعد
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->update(['is_active' => true]);

        // ═══════════════════════════════════════════════════════════
        // 2) تعطيل العروض المنتهية
        // ═══════════════════════════════════════════════════════════
        $expired = Promotion::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);

        // ═══════════════════════════════════════════════════════════
        // 3) مسح الكاش (بالمفتاح الصحيح!)
        // ═══════════════════════════════════════════════════════════
        if ($activated > 0 || $expired > 0) {
            Cache::forget('active_promotion_ids'); // ✅ المفتاح الصحيح
        }

        $this->info("تم تفعيل {$activated} عرض وتعطيل {$expired} عرض");

        return self::SUCCESS;
    }
}