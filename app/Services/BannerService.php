<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\BannerStat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BannerService
{
    /**
     * الحد الأقصى للبنرات النشطة.
     */
    private const MAX_ACTIVE = 20;

    /**
     * أسماء مواضع عرض البنرات.
     */
    private const PLACEMENT_LABELS = [
        'home_hero'      => 'البنر الرئيسي',
        'home_secondary' => 'بنر ثانوي',
        'sidebar'        => 'الشريط الجانبي',
        'footer'         => 'أسفل الصفحة',
    ];


    // =========================================================
    // 1. عرض البنرات حسب موضع العرض
    // =========================================================

    /**
     * جلب البنرات المناسبة لموضع العرض والجهاز والموقع.
     */
    public function getForPlacement(
        string $placement,
        int $limit = 5
    ): Collection {

        $banners = Banner::active()
            ->where('placement', $placement)

            ->where(function ($q) {
                $q->whereNull('max_impressions')
                    ->orWhereRaw(
                        'impressions_count < max_impressions'
                    );
            })

            ->where(function ($q) {
                $q->whereNull('max_clicks')
                    ->orWhereRaw(
                        'clicks_count < max_clicks'
                    );
            })

            ->orderBy('position')
            ->take($limit)
            ->get();

        $device = $this->getDeviceType();

        $city = session('user_city');

        $country = session('user_country');

        return $banners
            ->filter(function ($banner) use (
                $device,
                $city,
                $country
            ) {

                // استهداف الأجهزة
                if (
                    !empty($banner->target_devices)
                    && !in_array(
                        $device,
                        $banner->target_devices,
                        true
                    )
                ) {
                    return false;
                }

                // استهداف المدن
                if (
                    !empty($banner->target_cities)
                    && (
                        !$city
                        || !in_array(
                            $city,
                            $banner->target_cities,
                            true
                        )
                    )
                ) {
                    return false;
                }

                // استهداف الدول
                if (
                    !empty($banner->target_countries)
                    && (
                        !$country
                        || !in_array(
                            $country,
                            $banner->target_countries,
                            true
                        )
                    )
                ) {
                    return false;
                }

                return true;
            })
            ->values();
    }


    // =========================================================
    // 2. تسجيل مرات الظهور دفعة واحدة
    // =========================================================

    /**
     * تسجيل ظهور مجموعة من البنرات.
     *
     * تحديث impressions_count يتم باستعلام واحد،
     * ثم تحديث الإحصائيات اليومية لكل بنر.
     */
    public function trackImpressionsBatch($banners): void
    {
        if (!$banners || $banners->isEmpty()) {
            return;
        }

        $ids = $banners
            ->pluck('id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        // تحديث إجمالي مرات الظهور باستعلام واحد.
        Banner::whereIn('id', $ids)
            ->increment('impressions_count');

        // تحديث الإحصائيات اليومية حتى تتطابق المخططات
        // مع إجمالي مرات الظهور.
        foreach ($ids as $id) {
            $this->bumpStat(
                (int) $id,
                'impressions'
            );
        }
    }


    // =========================================================
    // 3. تسجيل ظهور بنر واحد
    // =========================================================

    /**
     * تسجيل ظهور بنر واحد.
     */
    public function trackImpression(Banner $banner): void
    {
        $banner->increment('impressions_count');

        $this->bumpStat(
            $banner->id,
            'impressions'
        );
    }


    // =========================================================
    // 4. تسجيل النقرات
    // =========================================================

    /**
     * تسجيل نقرة على بنر.
     */
    public function trackClick(Banner $banner): void
    {
        $banner->increment('clicks_count');

        $this->bumpStat(
            $banner->id,
            'clicks'
        );
    }


    // =========================================================
    // 5. تحديث الإحصائيات اليومية
    // =========================================================

    /**
     * زيادة سجل اليوم أو إنشاؤه عند عدم وجوده.
     */
    private function bumpStat(
        int $bannerId,
        string $column
    ): void {

        // حماية اسم العمود من أي قيمة غير مسموحة.
        if (!in_array($column, ['impressions', 'clicks'], true)) {
            throw new \InvalidArgumentException(
                'Invalid banner statistic column.'
            );
        }

        $today = today()->toDateString();

        // محاولة زيادة السجل الموجود.
        $updated = BannerStat::where('banner_id', $bannerId)
            ->whereDate('date', $today)
            ->increment($column);

        if ($updated > 0) {
            return;
        }

        // إنشاء سجل جديد عند عدم وجود سجل اليوم.
        try {

            BannerStat::create([
                'banner_id'         => $bannerId,
                'date'              => $today,
                'impressions'       => $column === 'impressions' ? 1 : 0,
                'clicks'             => $column === 'clicks' ? 1 : 0,
                'orders_generated'  => 0,
                'revenue_generated' => 0,
            ]);

        } catch (UniqueConstraintViolationException $e) {

            // ربما أنشأ طلب آخر سجل اليوم بالتزامن.
            BannerStat::where('banner_id', $bannerId)
                ->whereDate('date', $today)
                ->increment($column);

        }
    }


    // =========================================================
    // 6. تحديد نوع الجهاز
    // =========================================================

    /**
     * تحديد نوع الجهاز الذي يزور الموقع.
     */
    private function getDeviceType(): string
    {
        $userAgent = request()->userAgent() ?? '';

        if (
            preg_match(
                '/(tablet|ipad|playbook|silk)|(android(?!.*mobile))/i',
                $userAgent
            )
        ) {
            return 'tablet';
        }

        if (
            preg_match(
                '/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i',
                $userAgent
            )
        ) {
            return 'mobile';
        }

        return 'desktop';
    }


    // =========================================================
    // 7. إحصائيات البنرات العامة
    // =========================================================

    /**
     * إحصائيات لوحة إدارة البنرات.
     *
     * استعلام واحد لجميع البطاقات الإحصائية.
     */
    public function getStats(): array
    {
        $stats = Banner::query()
            ->selectRaw('
                COUNT(*) as total,

                COALESCE(
                    SUM(
                        CASE
                            WHEN is_active = 1 THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) as active,

                COALESCE(
                    SUM(
                        CASE
                            WHEN is_active = 0 THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) as inactive,

                COALESCE(
                    SUM(impressions_count),
                    0
                ) as impressions,

                COALESCE(
                    SUM(clicks_count),
                    0
                ) as clicks
            ')
            ->first();

        return [
            'total'       => (int) $stats->total,
            'active'      => (int) $stats->active,
            'inactive'    => (int) $stats->inactive,
            'impressions' => (int) $stats->impressions,
            'clicks'      => (int) $stats->clicks,
        ];
    }


    // =========================================================
    // 8. توزيع البنرات حسب الموضع
    // =========================================================

    /**
     * بيانات المخطط الدائري.
     */
    public function getPlacementStats(): Collection
    {
        return Banner::query()
            ->select(
                'placement',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('placement')
            ->get()
            ->map(function ($item) {

                return [
                    'name' => self::PLACEMENT_LABELS[
                        $item->placement
                    ] ?? $item->placement,

                    'value' => (int) $item->total,
                ];

            })
            ->values();
    }


    // =========================================================
    // 9. أداء البنرات خلال آخر 30 يومًا
    // =========================================================

    /**
     * بيانات مخطط الظهور والنقرات.
     *
     * يعتمد على جدول banner_stats.
     */
    public function getPerformanceStats(): Collection
    {
        $startDate = today()->subDays(29)->toDateString();

        $endDate = today()->toDateString();

        $dailyStats = BannerStat::query()
            ->selectRaw('
                DATE(date) as stat_date,
                SUM(impressions) as impressions,
                SUM(clicks) as clicks
            ')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->groupBy('stat_date')
            ->orderBy('stat_date')
            ->get()
            ->keyBy('stat_date');

        // إنشاء 30 يومًا حتى لو لم توجد بيانات لبعض الأيام.
        return collect(range(0, 29))
            ->map(function ($day) use ($dailyStats) {

                $date = today()
                    ->subDays(29 - $day)
                    ->toDateString();

                $row = $dailyStats->get($date);

                return [
                    'date' => $date,

                    'impressions' => (int) (
                        $row->impressions ?? 0
                    ),

                    'clicks' => (int) (
                        $row->clicks ?? 0
                    ),
                ];
            })
            ->values();
    }


    // =========================================================
    // 10. تفعيل وتعطيل البنرات
    // =========================================================

    /**
     * تفعيل أو تعطيل بنر.
     *
     * يحافظ على الحد الأقصى للبنرات النشطة.
     *
     * @return array{
     *     success: bool,
     *     message: string,
     *     is_active: bool
     * }
     */
    public function toggle(Banner $banner): array
    {
        return DB::transaction(function () use ($banner) {

            /*
             * قفل سجلات البنرات أثناء عملية التحقق والتحديث.
             * هذا يمنع عمليتي تفعيل متزامنتين من تجاوز الحد
             * في قواعد البيانات التي تدعم row-level locking.
             */
            $lockedBanners = Banner::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'is_active']);

            $currentBanner = $lockedBanners->firstWhere(
                'id',
                $banner->id
            );

            if (!$currentBanner) {
                return [
                    'success'   => false,
                    'message'   => 'البنر غير موجود.',
                    'is_active' => false,
                ];
            }

            $currentlyActive = (bool) $currentBanner->is_active;

            // التحقق من الحد عند التفعيل فقط.
            if (!$currentlyActive) {

                $activeCount = $lockedBanners
                    ->where('is_active', true)
                    ->count();

                if ($activeCount >= self::MAX_ACTIVE) {

                    return [
                        'success' => false,

                        'message' => 'لا يمكن تفعيل البنر. وصلت إلى الحد الأقصى وهو 20 بنرًا نشطًا.',

                        'is_active' => false,
                    ];
                }
            }

            $newStatus = !$currentlyActive;

            Banner::whereKey($banner->id)
                ->update([
                    'is_active' => $newStatus,
                ]);

            // تحديث نسخة النموذج الحالية.
            $banner->is_active = $newStatus;

            $this->flushBannerCache();

            return [
                'success' => true,

                'message' => $newStatus
                    ? 'تم تفعيل البنر بنجاح.'
                    : 'تم تعطيل البنر بنجاح.',

                'is_active' => $newStatus,
            ];

        }, 3);
    }


    // =========================================================
    // 11. انتهاء صلاحية البنرات
    // =========================================================

    /**
     * تعطيل البنرات المنتهية الصلاحية.
     *
     * @return int عدد البنرات التي تم تعطيلها.
     */
    public function expireBanners(): int
    {
        $count = Banner::query()
            ->where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update([
                'is_active' => false,
            ]);

        if ($count > 0) {
            $this->flushBannerCache();
        }

        return $count;
    }


    // =========================================================
    // 12. ترجمة مواضع العرض
    // =========================================================

    /**
     * الحصول على اسم موضع العرض بالعربية.
     */
    public function getPlacementLabel(string $placement): string
    {
        return self::PLACEMENT_LABELS[$placement]
            ?? $placement;
    }


    // =========================================================
    // 13. تفريغ كاش البنرات
    // =========================================================

    /**
     * تفريغ مفاتيح كاش البنرات المعروفة فقط.
     *
     * لا نستخدم Cache::flush() لأنه يمسح كاش التطبيق بالكامل.
     */
    public function flushBannerCache(): void
    {
        Cache::forget('banner_placements');
        Cache::forget('banner_stats');
        Cache::forget('banner_active_count');
    }
}