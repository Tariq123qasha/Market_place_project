<?php

namespace Database\Factories\Delivery;

use App\Enums\Delivery\TaskPriority;
use App\Enums\Delivery\TaskStatus;
use App\Enums\Delivery\TaskType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DeliveryTask;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DeliveryTaskFactory extends Factory
{
    protected $model = DeliveryTask::class;

    public function definition(): array
    {
        return [
            'task_number' => 'DT-' . date('Y') . '-' . str_pad((string) $this->faker->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'order_id'    => Order::factory(),
            'customer_id' => Customer::factory(),
            'branch_id'   => Branch::factory(),

            'delivery_address_snapshot' => [
                'city'              => 'الرياض',
                'district'          => $this->faker->randomElement(['العليا', 'الملز', 'النخيل', 'الياسمين']),
                'street'            => 'شارع ' . $this->faker->streetName(),
                'building_number'   => (string) $this->faker->numberBetween(1, 999),
                'apartment_number'  => (string) $this->faker->numberBetween(1, 50),
                'additional_directions' => null,
            ],
            'delivery_lat' => $this->faker->randomFloat(7, 24.5, 24.9),
            'delivery_lng' => $this->faker->randomFloat(7, 46.5, 47.0),

            'status'      => TaskStatus::PENDING_ASSIGNMENT->value,
            'priority'    => TaskPriority::NORMAL->value,
            'task_type'   => TaskType::DELIVERY->value,

            'pieces_count'     => $this->faker->numberBetween(1, 5),
            'total_weight_kg'  => $this->faker->randomFloat(2, 0.5, 15),
            'task_value'       => $this->faker->randomFloat(2, 50, 2000),
            'base_commission'  => 15.00,
            'bonus_commission' => 0,

            'attempt_count'   => 0,
            'rejection_count' => 0,
            'is_rto'          => false,

            'tracking_token'      => hash('sha256', Str::uuid() . microtime()),
            'tracking_expires_at' => now()->addDays(7),

            'due_at' => now()->addHours(24),
        ];
    }

    /**
     * مهمة مُسندة لمندوب ومقبولة.
     */
    public function accepted(): static
    {
        return $this->state(fn() => [
            'status'            => TaskStatus::ACCEPTED->value,
            'assignment_method' => 'auto',
            'assigned_at'       => now()->subMinutes(30),
            'accepted_at'       => now()->subMinutes(25),
        ]);
    }

    /**
     * في الطريق للمستودع.
     */
    public function headingToWarehouse(): static
    {
        return $this->accepted()->state(fn() => [
            'status' => TaskStatus::HEADING_TO_WAREHOUSE->value,
        ]);
    }

    /**
     * تم الاستلام من المستودع.
     */
    public function pickedUp(): static
    {
        return $this->accepted()->state(fn() => [
            'status'      => TaskStatus::PICKED_UP->value,
            'picked_up_at' => now()->subMinutes(15),
        ]);
    }

    /**
     * في الطريق للعميل.
     */
    public function headingToCustomer(): static
    {
        return $this->pickedUp()->state(fn() => [
            'status' => TaskStatus::HEADING_TO_CUSTOMER->value,
        ]);
    }

    /**
     * وصل للعميل.
     */
    public function arrivedAtCustomer(): static
    {
        return $this->headingToCustomer()->state(fn() => [
            'status'              => TaskStatus::ARRIVED_AT_CUSTOMER->value,
            'customer_arrived_at' => now()->subMinutes(2),
        ]);
    }

    /**
     * تم التسليم بنجاح.
     */
    public function delivered(): static
    {
        return $this->accepted()->state(fn() => [
            'status'        => TaskStatus::DELIVERED->value,
            'picked_up_at'  => now()->subHours(2),
            'delivered_at'  => now()->subMinutes(30),
            'total_minutes' => 90,
            'sla_breached'  => false,
        ]);
    }

    /**
     * فشل التوصيل.
     */
    public function failed(): static
    {
        return $this->pickedUp()->state(fn() => [
            'status'         => TaskStatus::FAILED->value,
            'failed_at'      => now()->subMinutes(10),
            'attempt_count'  => 1,
        ]);
    }

    /**
     * RTO.
     */
    public function rto(): static
    {
        return $this->failed()->state(fn() => [
            'status'         => TaskStatus::RETURNED_TO_ORIGIN->value,
            'rto_at'         => now(),
            'is_rto'         => true,
            'attempt_count'  => 3,
        ]);
    }

    /**
     * مهمة عاجلة.
     */
    public function urgent(): static
    {
        return $this->state(fn() => [
            'priority' => TaskPriority::URGENT->value,
            'due_at'   => now()->addHours(2),
        ]);
    }

    /**
     * إسناد ذاتي (Self-assignment).
     */
    public function selfAssigned(): static
    {
        return $this->state(fn() => [
            'assignment_method' => 'self',
            'bonus_commission'  => 5.00,
        ]);
    }

    /**
     * مهمة متأخرة عن SLA.
     */
    public function late(): static
    {
        return $this->delivered()->state(fn() => [
            'due_at'        => now()->subHours(3),
            'sla_breached'  => true,
        ]);
    }
}