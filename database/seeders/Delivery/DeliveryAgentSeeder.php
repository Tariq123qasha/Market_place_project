<?php

namespace Database\Seeders\Delivery;

use App\Models\Branch;
use App\Models\DeliveryAgent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeliveryAgentSeeder extends Seeder
{
    /**
     * 5 مندوبين موزّعين على 5 فروع مختلفة
     * كل واحد له: User + DeliveryAgent + Wallet
     */
    public function run(): void
    {
        $branches = Branch::where('status', 'active')->with('user')->get();

        if ($branches->isEmpty()) {
            $this->command->error('❌ No active branches. Run DemoDataSeeder first.');
            return;
        }

        $agentsData = [
            [
                'email'      => 'agent1@delivery.test',
                'phone'      => '+966540000001',
                'first_name' => 'محمد',
                'last_name'  => 'العتيبي',
                'nationality'=> 'سعودي',
                'agent_type' => 'internal',
                'commission_type' => 'per_task',
                'commission_value'=> 15.00,
                'salary_base'    => 3500.00,
            ],
            [
                'email'      => 'agent2@delivery.test',
                'phone'      => '+966540000002',
                'first_name' => 'أحمد',
                'last_name'  => 'القحطاني',
                'nationality'=> 'سعودي',
                'agent_type' => 'contractor',
                'commission_type' => 'per_task',
                'commission_value'=> 18.00,
                'salary_base'    => 0,
            ],
            [
                'email'      => 'agent3@delivery.test',
                'phone'      => '+966540000003',
                'first_name' => 'عبدالله',
                'last_name'  => 'الغامدي',
                'nationality'=> 'سعودي',
                'agent_type' => 'internal',
                'commission_type' => 'percentage',
                'commission_value'=> 5.00,
                'salary_base'    => 3000.00,
            ],
            [
                'email'      => 'agent4@delivery.test',
                'phone'      => '+966540000004',
                'first_name' => 'خالد',
                'last_name'  => 'الزهراني',
                'nationality'=> 'سعودي',
                'agent_type' => 'part_time',
                'commission_type' => 'per_task',
                'commission_value'=> 20.00,
                'salary_base'    => 1500.00,
            ],
            [
                'email'      => 'agent5@delivery.test',
                'phone'      => '+966540000005',
                'first_name' => 'سلطان',
                'last_name'  => 'الشمري',
                'nationality'=> 'سعودي',
                'agent_type' => 'internal',
                'commission_type' => 'per_task',
                'commission_value'=> 15.00,
                'salary_base'    => 3500.00,
            ],
        ];

        DB::transaction(function () use ($agentsData, $branches) {
            foreach ($agentsData as $idx => $data) {
                // ═══════════════════════════════════════════════════════
                // 1) User
                // ═══════════════════════════════════════════════════════
                $user = User::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'uuid'               => (string) Str::uuid(),
                        'first_name'         => $data['first_name'],
                        'last_name'          => $data['last_name'],
                        'phone'              => $data['phone'],
                        'phone_country_code' => '+966',
                        'password'           => Hash::make('Agent@123456'),
                        'user_type'          => 'delivery_agent',
                        'status'             => 'active',
                        'email_verified_at'  => now(),
                        'phone_verified_at'  => now(),
                        'preferred_language' => 'ar',
                        'preferred_currency' => 'SAR',
                    ]
                );

                if (!$user->hasRole('delivery_agent')) {
                    $user->assignRole('delivery_agent');
                }

                // ═══════════════════════════════════════════════════════
                // 2) Wallet
                // ═══════════════════════════════════════════════════════
                Wallet::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'available_balance' => 0,
                        'pending_balance'   => 0,
                        'frozen_balance'    => 0,
                        'total_deposited'   => 0,
                        'total_withdrawn'   => 0,
                        'total_earned'      => 0,
                        'total_spent'       => 0,
                        'status'            => 'active',
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 3) Assign to branch (round-robin)
                // ═══════════════════════════════════════════════════════
                $branch = $branches[$idx % $branches->count()];

                $warehouseId = $branch->primary_warehouse_id
                    ?? Warehouse::where('branch_id', $branch->id)
                        ->where('is_default', true)
                        ->value('id')
                    ?? Warehouse::where('branch_id', $branch->id)->value('id');

                // ═══════════════════════════════════════════════════════
                // 4) DeliveryAgent
                // ═══════════════════════════════════════════════════════
                DeliveryAgent::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'branch_id'            => $branch->id,
                        'primary_warehouse_id' => $warehouseId,
                        'employee_number'      => 'AGT-' . date('Y') . '-' . str_pad($idx + 1, 4, '0', STR_PAD_LEFT),
                        'full_name'            => "{$data['first_name']} {$data['last_name']}",
                        'short_name'           => $data['first_name'],
                        'agent_type'           => $data['agent_type'],
                        'role_level'           => $idx < 2 ? 'senior' : 'standard',
                        'status'               => 'active',

                        // Contact
                        'phone'                => $data['phone'],
                        'phone_alternate'      => null,
                        'whatsapp'             => $data['phone'],
                        'email'                => $data['email'],
                        'avatar_url'           => "https://ui-avatars.com/api/?name=" . urlencode($data['first_name'] . '+' . $data['last_name']) . "&background=6366f1&color=fff&size=200",

                        // Personal
                        'gender'               => 'male',
                        'birth_date'           => now()->subYears(rand(23, 40))->subDays(rand(1, 365)),
                        'nationality'          => $data['nationality'],

                        // KYC
                        'national_id'          => '1' . rand(100000000, 999999999),
                        'national_id_expiry'   => now()->addYears(rand(1, 5)),
                        'kyc_status'           => 'verified',
                        'kyc_verified_at'      => now(),
                        'kyc_verified_by'      => null,
                        'security_check_status'=> 'passed',

                        // License
                        'driver_license_number'=> 'LIC' . rand(10000000, 99999999),
                        'driver_license_expiry'=> now()->addYears(rand(1, 3)),

                        // Vehicle
                        'vehicle'              => [
                            'type'         => ['motorcycle', 'car', 'van'][$idx % 3],
                            'make'         => ['Honda', 'Toyota', 'Yamaha', 'Hyundai'][$idx % 4],
                            'model'        => (string) rand(2018, 2024),
                            'year'         => rand(2018, 2024),
                            'plate_number' => 'ABC-' . rand(1000, 9999),
                            'color'        => ['أبيض', 'أسود', 'أحمر', 'أزرق'][$idx % 4],
                        ],

                        // Home location (Riyadh)
                        'home_latitude'        => 24.7136 + (rand(-100, 100) / 1000),
                        'home_longitude'       => 46.6753 + (rand(-100, 100) / 1000),

                        // Emergency
                        'emergency_contact'    => [
                            'name'     => 'قريب ' . $data['first_name'],
                            'relation' => 'أخ',
                            'phone'    => '+9665500000' . str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
                        ],

                        // Contract
                        'contract_type'        => $data['agent_type'] === 'contractor' ? 'freelance' : 'full_time',
                        'contract_start_at'    => now()->subMonths(rand(1, 24)),
                        'contract_end_at'      => null,
                        'salary_base'          => $data['salary_base'],
                        'commission_type'      => $data['commission_type'],
                        'commission_value'     => $data['commission_value'],

                        // Bank
                        'bank_name'            => 'الراجحي',
                        'bank_iban'            => 'SA' . rand(100000000000000000, 999999999999999999),
                        'bank_account_name'    => "{$data['first_name']} {$data['last_name']}",
                        'bank_swift'           => 'RJHISARI',

                        // Stats
                        'rating_avg'           => rand(35, 50) / 10,
                        'rating_count'         => rand(20, 200),
                        'total_deliveries'     => rand(100, 800),
                        'total_failures'       => rand(0, 20),
                        'total_rto'            => rand(0, 10),
                        'current_load'         => 0,
                        'today_completed'      => 0,

                        // Status
                        'presence'             => 'offline',
                        'workload'             => 'unavailable',
                        'in_shift'             => false,

                        // Hiring
                        'hired_at'             => now()->subMonths(rand(1, 24)),
                    ]
                );
            }
        });

        $this->reportSummary();
    }

    private function reportSummary(): void
    {
        $this->command->info('✅ Delivery agents seeded:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Total delivery_agents',       DeliveryAgent::count()],
                ['Active agents',               DeliveryAgent::where('status', 'active')->count()],
                ['Online agents',               DeliveryAgent::where('presence', 'online')->count()],
                ['KYC verified',                DeliveryAgent::where('kyc_status', 'verified')->count()],
                ['Delivery agent Users',        User::where('user_type', 'delivery_agent')->count()],
            ]
        );

        $this->command->info('');
        $this->command->info('  Agents:');
        foreach (DeliveryAgent::with(['branch.store', 'user'])->get() as $agent) {
            $this->command->info("  ├─ {$agent->employee_number} | {$agent->full_name} | {$agent->branch?->store?->name} | {$agent->phone}");
        }
    }
}