<?php

namespace App\Services;

use App\Models\GeneratedCoupon;
use App\Models\Promotion;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BulkCouponGenerator
{
    /**
     * ✅ توليد أكواد كوبونات جماعية (Bulk Insert — سرعة 100x)
     */
    public function generate(Promotion $promotion, int $count, int $length = 8): array
    {
        $batchId = 'BATCH-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        // ═══════════════════════════════════════════════════════════
        // 1) توليد الأكواد في الذاكرة (بدون DB)
        // ═══════════════════════════════════════════════════════════
        $codes = [];
        $attempts = 0;
        $maxAttempts = $count * 5;

        while (count($codes) < $count && $attempts < $maxAttempts) {
            $codes[strtoupper(Str::random($length))] = true;
            $attempts++;
        }

        $codes = array_keys($codes);

        // ═══════════════════════════════════════════════════════════
        // 2) استبعاد الموجود (استعلام واحد)
        // ═══════════════════════════════════════════════════════════
        $existing = GeneratedCoupon::whereIn('code', $codes)
            ->pluck('code')
            ->all();

        $finalCodes = array_values(array_diff($codes, $existing));

        if (empty($finalCodes)) {
            return [
                'batch_id' => $batchId,
                'count'    => 0,
                'codes'    => [],
            ];
        }

        // ═══════════════════════════════════════════════════════════
        // 3) Bulk Insert (في chunks)
        // ═══════════════════════════════════════════════════════════
        $now = now();
        $insertData = array_map(fn($code) => [
            'promotion_id' => $promotion->id,
            'batch_id'     => $batchId,
            'code'         => $code,
            'is_used'      => false,
            'created_at'   => $now,
            'updated_at'   => $now,
        ], $finalCodes);

        foreach (array_chunk($insertData, 500) as $chunk) {
            GeneratedCoupon::insert($chunk);
        }

        return [
            'batch_id' => $batchId,
            'count'    => count($finalCodes),
            'codes'    => $finalCodes,
        ];
    }
}