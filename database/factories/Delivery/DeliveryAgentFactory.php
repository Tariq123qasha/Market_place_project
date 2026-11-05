<?php

namespace Database\Factories\Delivery;

use App\Enums\Delivery\AgentStatus;
use App\Enums\Delivery\AgentType;
use App\Enums\Delivery\AvailabilityState;
use App\Enums\Delivery\WorkloadState;
use App\Models\DeliveryAgent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DeliveryAgentFactory extends Factory
{
    protected $model = DeliveryAgent::class;

    public function definition(): array
    {
        $firstName = $this->faker->randomElement([
            'محمد', 'أحمد', 'عبدالله', 'خالد', 'سلطان',
            'فهد', 'بندر', 'ياسر', 'عمر', 'سعود',
        ]);
        $lastName = $this->faker->randomElement([
            'العتيبي', 'القحطاني', 'الغامدي', 'الزهراني', 'الشمري',
            'الحربي', 'الدوسري', 'العنزي', 'المطيري', 'السبيعي',
        ]);
        $fullName = "{$firstName} {$lastName}";

        return [
            'employee_number' => 'AGT-' . date('Y') . '-' . str_pad((string) $this->faker->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'full_name'       => $fullName,
            'short_name'      => $firstName,
            'agent_type'      => $this->faker->randomElement(AgentType::cases())->value,
            'role_level'      => $this->faker->randomElement(['junior', 'standard', 'senior']),
            'status'          => AgentStatus::ACTIVE->value,

            'phone'           => '+9665' . $this->faker->unique()->numerify('########'),
            'phone_alternate' => null,
            'whatsapp'        => '+9665' . $this->faker->numerify('########'),
            'email'           => null,
            'avatar_url'      => null,

            'gender'          => 'male',
            'birth_date'      => $this->faker->dateTimeBetween('-45 years', '-22 years')->format('Y-m-d'),
            'nationality'     => $this->faker->randomElement(['سعودي', 'يمني', 'مصري', 'سوداني', 'أردني']),

            'national_id'          => $this->faker->unique()->numerify('1##########'),
            'national_id_expiry'   => $this->faker->dateTimeBetween('+1 month', '+5 years')->format('Y-m-d'),
            'kyc_status'           => 'verified',
            'kyc_verified_at'      => now(),
            'security_check_status' => 'passed',

            'driver_license_number' => $this->faker->unique()->numerify('LIC########'),
            'driver_license_expiry' => $this->faker->dateTimeBetween('+1 month', '+3 years')->format('Y-m-d'),

            'vehicle' => [
                'type'                  => $this->faker->randomElement(['motorcycle', 'car', 'van', 'truck']),
                'make'                  => $this->faker->randomElement(['Honda', 'Yamaha', 'Toyota', 'Hyundai', 'Isuzu']),
                'model'                 => $this->faker->year(),
                'year'                  => $this->faker->numberBetween(2018, 2024),
                'plate_number'          => $this->faker->bothify('?####??'),
                'color'                 => $this->faker->randomElement(['أبيض', 'أسود', 'أحمر', 'أزرق', 'فضي']),
                'registration_number'   => $this->faker->bothify('REG####??'),
                'registration_expiry'   => $this->faker->dateTimeBetween('+1 month', '+2 years')->format('Y-m-d'),
                'insurance_number'      => $this->faker->bothify('INS####??'),
                'insurance_expiry'      => $this->faker->dateTimeBetween('+1 month', '+1 year')->format('Y-m-d'),
            ],

            'home_latitude'   => $this->faker->randomFloat(7, 24.5, 24.9),
            'home_longitude'  => $this->faker->randomFloat(7, 46.5, 47.0),

            'emergency_contact' => [
                'name'     => $this->faker->name('ar_SA'),
                'relation' => $this->faker->randomElement(['أخ', 'أب', 'أم', 'ابن العم', 'صديق']),
                'phone'    => '+9665' . $this->faker->numerify('########'),
            ],

            'contract_type'     => 'full_time',
            'contract_start_at' => $this->faker->dateTimeBetween('-2 years', '-1 month')->format('Y-m-d'),
            'contract_end_at'   => null,
            'salary_base'       => $this->faker->numberBetween(3000, 6000),
            'commission_type'   => 'per_task',
            'commission_value'  => $this->faker->randomElement([10, 12, 15, 18, 20]),

            'bank_name'         => $this->faker->randomElement(['الراجحي', 'الأهلي', 'الرياض', 'سامبا']),
            'bank_iban'         => 'SA' . $this->faker->numerify('##################'),
            'bank_account_name' => $fullName,
            'bank_swift'        => 'RJHISARI',

            'rating_avg'       => $this->faker->randomFloat(2, 3.5, 5.0),
            'rating_count'     => $this->faker->numberBetween(10, 200),
            'total_deliveries' => $this->faker->numberBetween(50, 1500),
            'total_failures'   => $this->faker->numberBetween(0, 30),
            'total_rto'        => $this->faker->numberBetween(0, 15),
            'current_load'     => 0,
            'today_completed'  => 0,

            'presence'  => AvailabilityState::OFFLINE->value,
            'workload'  => WorkloadState::AVAILABLE->value,
            'in_shift'  => false,

            'hired_at' => $this->faker->dateTimeBetween('-2 years', '-1 month'),
        ];
    }

    /**
     * مندوب نشط (Online + Available + في وردية).
     */
    public function active(): static
    {
        return $this->state(fn() => [
            'status'      => AgentStatus::ACTIVE->value,
            'presence'    => AvailabilityState::ONLINE->value,
            'workload'    => WorkloadState::AVAILABLE->value,
            'in_shift'    => true,
            'last_ping_at' => now(),
            'last_lat'    => $this->faker->randomFloat(7, 24.5, 24.9),
            'last_lng'    => $this->faker->randomFloat(7, 46.5, 47.0),
        ]);
    }

    /**
     * مندوب مشغول.
     */
    public function busy(): static
    {
        return $this->active()->state(fn() => [
            'workload'     => WorkloadState::ON_TASK->value,
            'current_load' => $this->faker->numberBetween(1, 4),
        ]);
    }

    /**
     * مندوب غير نشط.
     */
    public function offline(): static
    {
        return $this->state(fn() => [
            'presence' => AvailabilityState::OFFLINE->value,
            'workload' => WorkloadState::UNAVAILABLE->value,
            'in_shift' => false,
        ]);
    }

    /**
     * KYC معلق.
     */
    public function pendingKyc(): static
    {
        return $this->state(fn() => [
            'kyc_status'      => 'pending',
            'kyc_verified_at' => null,
            'kyc_verified_by' => null,
        ]);
    }

    /**
     * مندوب متميز (تقييم عالٍ).
     */
    public function topRated(): static
    {
        return $this->state(fn() => [
            'rating_avg'       => $this->faker->randomFloat(2, 4.8, 5.0),
            'total_deliveries' => $this->faker->numberBetween(800, 2000),
            'total_failures'   => $this->faker->numberBetween(0, 5),
            'role_level'       => 'senior',
        ]);
    }

    /**
     * مندوب جديد (بدون تاريخ).
     */
    public function newbie(): static
    {
        return $this->state(fn() => [
            'rating_avg'       => 0,
            'rating_count'     => 0,
            'total_deliveries' => 0,
            'total_failures'   => 0,
            'role_level'       => 'junior',
        ]);
    }

    /**
     * إنشاء مرتبط بمستخدم (يُستخدم في Seeders).
     */
    public function forUser(User $user): static
    {
        return $this->state(fn() => [
            'user_id' => $user->id,
        ]);
    }
}