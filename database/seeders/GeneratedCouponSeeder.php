<?php

namespace Database\Seeders;

use App\Models\GeneratedCoupon;
use App\Models\Promotion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeneratedCouponSeeder extends Seeder
{
    /**
     * توليد كوبونات Bulk للعروض التي لديها code
     */
    public function run(): void
    {
        // فقط العروض مع code و is_auto_apply = false
        $promotions = Promotion::whereNotNull('code')
            ->where('is_auto_apply', false)
            ->where('is_active', true)
            ->get();

        if ($promotions->isEmpty()) {
            $this->command->info('ℹ️ No eligible promotions for bulk coupons');
            return;
        }

        $created = 0;

        foreach ($promotions as $promotion) {
            // Skip if already has generated coupons
            if (GeneratedCoupon::where('promotion_id', $promotion->id)->exists()) {
                continue;
            }

            // Only generate for promotions that allow multiple uses
            $totalLimit = $promotion->usage_limit_total ?? 10;
            $batchCount = min($totalLimit, rand(5, 20));

            DB::transaction(function () use ($promotion, $batchCount, &$created) {
                $batchId = 'BATCH-' . date('Ymd') . '-' . strtoupper(Str::random(6));

                for ($i = 0; $i < $batchCount; $i++) {
                    $code = $this->generateUniqueCode();

                    GeneratedCoupon::create([
                        'promotion_id' => $promotion->id,
                        'batch_id'     => $batchId,
                        'code'         => $code,
                        'is_used'      => false,
                        'used_by'      => null,
                        'used_at'      => null,
                        'order_id'     => null,
                    ]);

                    $created++;
                }
            });
        }

        $this->command->info('');
        $this->command->info("✅ Generated coupons: {$created} new, " . GeneratedCoupon::count() . " total");
    }

    /**
     * توليد كود فريد (8 أحرف/أرقام)
     */
    private function generateUniqueCode(): string
    {
        $attempts = 0;
        $maxAttempts = 20;

        while ($attempts < $maxAttempts) {
            $code = strtoupper(Str::random(8));

            if (!GeneratedCoupon::where('code', $code)->exists()) {
                return $code;
            }

            $attempts++;
        }

        // Fallback
        return 'CPN-' . strtoupper(Str::random(10));
    }
}