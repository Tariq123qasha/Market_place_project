<?php

namespace Database\Factories\Delivery;

use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentShift;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryAgentShiftFactory extends Factory
{
    protected $model = DeliveryAgentShift::class;

    public function definition(): array
    {
        $shiftCode = $this->faker->randomElement(['MORNING', 'EVENING', 'NIGHT']);
        [$start, $end] = match ($shiftCode) {
            'MORNING' => ['08:00', '16:00'],
            'EVENING' => ['16:00', '00:00'],
            'NIGHT'   => ['00:00', '08:00'],
        };

        return [
            'agent_id'      => DeliveryAgent::factory(),
            'shift_code'    => $shiftCode,
            'shift_date'    => today(),
            'planned_start' => $start,
            'planned_end'   => $end,
            'status'        => 'scheduled',
        ];
    }

    public function active(): static
    {
        return $this->state(fn() => [
            'status'       => 'active',
            'actual_start' => now()->subHours(2),
            'check_in_at'  => now()->subHours(2),
            'check_in_lat' => 24.7136,
            'check_in_lng' => 46.6753,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn() => [
            'status'       => 'completed',
            'shift_date'   => now()->subDay(),
            'actual_start' => now()->subDay()->setTime(8, 0),
            'actual_end'   => now()->subDay()->setTime(16, 0),
            'check_in_at'  => now()->subDay()->setTime(8, 0),
            'check_out_at' => now()->subDay()->setTime(16, 0),
            'worked_hours' => 8.0,
        ]);
    }

    public function missed(): static
    {
        return $this->state(fn() => [
            'shift_date' => now()->subDay(),
            'status'     => 'absent',
        ]);
    }
}