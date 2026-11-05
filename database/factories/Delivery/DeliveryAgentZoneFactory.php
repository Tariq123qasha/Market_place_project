<?php

namespace Database\Factories\Delivery;

use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentZone;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryAgentZoneFactory extends Factory
{
    protected $model = DeliveryAgentZone::class;

    public function definition(): array
    {
        $districts = [
            'العليا', 'الملز', 'المرسلات', 'حطين', 'النخيل',
            'الياسمين', 'الربيع', 'الورود', 'السليمانية', 'المروج',
        ];

        return [
            'agent_id'    => DeliveryAgent::factory(),
            'name'        => 'منطقة ' . $this->faker->randomElement($districts),
            'zone_type'   => 'city',
            'coverage'    => [
                'city' => 'الرياض',
            ],
            'priority'    => $this->faker->numberBetween(1, 5),
            'is_primary'  => false,
            'is_active'   => true,
            'starts_at'   => now(),
            'expires_at'  => null,
        ];
    }

    public function radius(float $lat = 24.7136, float $lng = 46.6753, float $km = 15): static
    {
        return $this->state(fn() => [
            'zone_type' => 'radius',
            'coverage'  => [
                'lat'       => $lat,
                'lng'       => $lng,
                'radius_km' => $km,
            ],
        ]);
    }

    public function district(string $district = 'العليا'): static
    {
        return $this->state(fn() => [
            'zone_type' => 'district',
            'name'      => "حي {$district}",
            'coverage'  => ['districts' => [$district]],
        ]);
    }

    public function primary(): static
    {
        return $this->state(['is_primary' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}