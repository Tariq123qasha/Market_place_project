<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\BannerStat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BannerStatsSeeder extends Seeder
{
    /**
     * إحصائيات آخر 30 يوم لكل بنر نشط
     */
    public function run(): void
    {
        $banners = Banner::where('is_active', true)->get();

        if ($banners->isEmpty()) {
            $this->command->warn('⏭️ No active banners');
            return;
        }

        $created = 0;
        $totalImpressions = 0;
        $totalClicks = 0;

        foreach ($banners as $banner) {
            // Skip if already has stats
            if (BannerStat::where('banner_id', $banner->id)->exists()) {
                continue;
            }

            DB::transaction(function () use ($banner, &$created, &$totalImpressions, &$totalClicks) {
                // 30 days of stats
                for ($day = 30; $day >= 0; $day--) {
                    $date = now()->subDays($day);

                    // Random impressions (more on weekends)
                    $dayOfWeek = $date->dayOfWeek;
                    $isWeekend = in_array($dayOfWeek, [5, 6], true);
                    $baseImpressions = $isWeekend ? rand(200, 500) : rand(100, 300);

                    $impressions = $baseImpressions;
                    // Click-through rate: 1.5% - 5%
                    $ctr = rand(15, 50) / 1000;
                    $clicks = (int) round($impressions * $ctr);

                    // Conversion rate: 1% - 3% of clicks
                    $conversionRate = rand(1, 3) / 100;
                    $orders = (int) round($clicks * $conversionRate);
                    $revenue = round($orders * rand(150, 500), 2);

                    BannerStat::create([
                        'banner_id'        => $banner->id,
                        'date'             => $date->toDateString(),
                        'impressions'      => $impressions,
                        'clicks'           => $clicks,
                        'orders_generated' => $orders,
                        'revenue_generated'=> $revenue,
                    ]);

                    $totalImpressions += $impressions;
                    $totalClicks += $clicks;
                    $created++;
                }

                // Update banner counters
                $banner->update([
                    'impressions_count' => BannerStat::where('banner_id', $banner->id)->sum('impressions'),
                    'clicks_count'      => BannerStat::where('banner_id', $banner->id)->sum('clicks'),
                ]);
            });
        }

        $this->command->info('');
        $this->command->info("✅ Banner stats: {$created} records");
        $this->command->info('   Total impressions: ' . number_format($totalImpressions));
        $this->command->info('   Total clicks: ' . number_format($totalClicks));
        $this->command->info('   CTR: ' . round(($totalClicks / max(1, $totalImpressions)) * 100, 2) . '%');
    }
}