<?php

namespace Database\Seeders;

use App\Models\FeaturedStore;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FeaturedStoreSeeder extends Seeder
{
    /**
     * 3 متاجر مميزة (premium stores)
     */
    public function run(): void
    {
        $stores = Store::where('status', 'active')
            ->whereHas('branch', function ($q) {
                $q->where('plan', 'premium');
            })
            ->take(3)
            ->get();

        if ($stores->isEmpty()) {
            // Fallback: any active stores
            $stores = Store::where('status', 'active')->take(3)->get();
        }

        if ($stores->isEmpty()) {
            $this->command->warn('⏭️ No active stores');
            return;
        }

        $created = 0;
        $labels = ['متجر مميز', 'الأعلى تقييماً', 'الأكثر مبيعاً'];

        DB::transaction(function () use ($stores, $labels, &$created) {
            foreach ($stores as $idx => $store) {
                // Skip if already featured
                if (FeaturedStore::where('store_id', $store->id)->exists()) {
                    continue;
                }

                FeaturedStore::create([
                    'store_id'      => $store->id,
                    'branch_id'     => $store->branch_id,
                    'position'      => $idx + 1,
                    'featured_label'=> $labels[$idx] ?? 'متجر مميز',
                    'starts_at'     => now(),
                    'expires_at'    => now()->addDays(30),
                    'is_active'     => true,
                ]);

                $created++;
            }
        });

        $this->command->info("✅ Featured stores: {$created} new, " . FeaturedStore::count() . " total");
    }
}