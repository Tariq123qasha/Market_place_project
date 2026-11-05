<?php

namespace Database\Seeders\Delivery;

use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentZone;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeliveryZoneSeeder extends Seeder
{
    /**
     * كل مندوب له 1-2 zone:
     *  - Zone رئيسية تغطي مدينة الفرع
     *  - Zone احتياطية (نصف الفروع فقط)
     */
    public function run(): void
    {
        $agents = DeliveryAgent::where('status', 'active')->get();

        if ($agents->isEmpty()) {
            $this->command->warn('⏭️ No active agents. Run DeliveryAgentSeeder first.');
            return;
        }

        // City map per branch
        $cityMap = [
            1 => 'الرياض', 2 => 'جدة', 3 => 'الدمام',
            4 => 'مكة المكرمة', 5 => 'المدينة المنورة',
            6 => 'الرياض', 7 => 'الخبر',
        ];

        $created = 0;

        DB::transaction(function () use ($agents, $cityMap, &$created) {
            foreach ($agents as $idx => $agent) {
                // ═══════════════════════════════════════════════════════
                // 1) Find branch's shipping zone
                // ═══════════════════════════════════════════════════════
                $shippingZone = ShippingZone::where('branch_id', $agent->branch_id)
                    ->where('is_active', true)
                    ->first();

                if (!$shippingZone) {
                    $this->command->warn("  ⚠️ Agent #{$agent->id}: no shipping zone for branch #{$agent->branch_id}");
                    continue;
                }

                $city = $cityMap[$agent->branch_id] ?? 'الرياض';

                // ═══════════════════════════════════════════════════════
                // 2) Primary zone
                // ═══════════════════════════════════════════════════════
                $primaryExists = DeliveryAgentZone::where('agent_id', $agent->id)
                    ->where('is_primary', true)
                    ->exists();

                if (!$primaryExists) {
                    DeliveryAgentZone::create([
                        'agent_id'         => $agent->id,
                        'shipping_zone_id' => $shippingZone->id,
                        'name'             => "منطقة {$agent->short_name} الرئيسية - {$city}",
                        'zone_type'        => 'city',
                        'coverage'         => ['cities' => [$city]],
                        'priority'         => 1,
                        'is_primary'       => true,
                        'is_active'        => true,
                        'starts_at'        => now(),
                        'expires_at'       => null,
                        'notes'            => 'المنطقة الرئيسية الافتراضية',
                    ]);
                    $created++;
                }

                // ═══════════════════════════════════════════════════════
                // 3) Secondary zone (for half the agents)
                // ═══════════════════════════════════════════════════════
                if ($idx % 2 === 0) {
                    $secondaryExists = DeliveryAgentZone::where('agent_id', $agent->id)
                        ->where('is_primary', false)
                        ->exists();

                    if (!$secondaryExists) {
                        // Radius zone around agent's home
                        DeliveryAgentZone::create([
                            'agent_id'         => $agent->id,
                            'shipping_zone_id' => $shippingZone->id,
                            'name'             => "منطقة {$agent->short_name} الإضافية (Radius 20km)",
                            'zone_type'        => 'radius',
                            'coverage'         => [
                                'lat'       => (float) ($agent->home_latitude ?? 24.7136),
                                'lng'       => (float) ($agent->home_longitude ?? 46.6753),
                                'radius_km' => 20,
                            ],
                            'priority'         => 2,
                            'is_primary'       => false,
                            'is_active'        => true,
                            'starts_at'        => now(),
                            'expires_at'       => null,
                            'notes'            => 'منطقة إضافية بنصف قطر 20 كم',
                        ]);
                        $created++;
                    }
                }
            }
        });

        $this->command->info("✅ Delivery agent zones: {$created} new, " . DeliveryAgentZone::count() . " total");
    }
}