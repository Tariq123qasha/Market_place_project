<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\BannerStat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BannerService
{
    public function getForPlacement(string $placement, int $limit = 5): Collection
    {
        $banners = Banner::active()
            ->where('placement', $placement)
            ->where(function ($q) {
                $q->whereNull('max_impressions')
                  ->orWhereRaw('impressions_count < max_impressions');
            })
            ->where(function ($q) {
                $q->whereNull('max_clicks')
                  ->orWhereRaw('clicks_count < max_clicks');
            })
            ->orderBy('position')
            ->take($limit)
            ->get();

        $device  = $this->getDeviceType();
        $city    = session('user_city');
        $country = session('user_country');

        return $banners->filter(function ($banner) use ($device, $city, $country) {
            if (!empty($banner->target_devices) && !in_array($device, $banner->target_devices)) {
                return false;
            }
            if (!empty($banner->target_cities) && (!$city || !in_array($city, $banner->target_cities))) {
                return false;
            }
            if (!empty($banner->target_countries) && (!$country || !in_array($country, $banner->target_countries))) {
                return false;
            }
            return true;
        })->values();
    }
public function trackImpressionsBatch($banners): void
{
    if ($banners->isEmpty()) return;
    
    $ids = $banners->pluck('id')->toArray();
    
    // ✅ استعلام واحد يُحدّث كل البانرات دفعة واحدة
    \App\Models\Banner::whereIn('id', $ids)->increment('impressions_count');
}
    /**
     * ✅ هذا هو الإصلاح — لم يعد يستخدم firstOrNew
     */
    public function trackImpression(Banner $banner): void
    {
        $banner->increment('impressions_count');
        $this->bumpStat($banner->id, 'impressions');
    }

    public function trackClick(Banner $banner): void
    {
        $banner->increment('clicks_count');
        $this->bumpStat($banner->id, 'clicks');
    }

    /**
     * زيادة ذرّية لسجل اليوم — تُنشئ السجل إن لم يوجد
     */
 private function bumpStat(int $bannerId, string $column): void
{
    $today = today()->toDateString();

    // ✅ التعديل 1: whereDate بدل where
    $updated = BannerStat::where('banner_id', $bannerId)
        ->whereDate('date', $today)
        ->increment($column);

    if ($updated > 0) {
        return;
    }

    try {
        $stat = new BannerStat();
        $stat->banner_id         = $bannerId;
        $stat->date              = $today;
        $stat->impressions       = $column === 'impressions' ? 1 : 0;
        $stat->clicks            = $column === 'clicks'      ? 1 : 0;
        $stat->orders_generated  = 0;
        $stat->revenue_generated = 0;
        $stat->save();
    } catch (UniqueConstraintViolationException $e) {
        // ✅ التعديل 2: whereDate بدل where
        BannerStat::where('banner_id', $bannerId)
            ->whereDate('date', $today)
            ->increment($column);
    }
}

    private function getDeviceType(): string
    {
        $userAgent = request()->userAgent();

        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }

        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public function expireBanners(): int
    {
        $count = Banner::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);

        if ($count > 0) {
            $this->flushBannerCache();
        }

        return $count;
    }

    public function flushBannerCache(): void
    {
        Cache::flush();
    }
}