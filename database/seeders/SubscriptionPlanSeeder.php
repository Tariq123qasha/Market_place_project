<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name'                => 'الخطة المجانية',
                'description'         => 'خطة مجانية للمتاجر الناشئة',
                'price'               => 0,
                'billing_cycle'       => 'monthly',
                'trial_days'          => 0,
                'max_products'        => 20,
                'commission_discount' => 0,
                'features'            => ['basic_support' => true, 'analytics' => 'basic'],
                'is_active'           => true,
                'position'            => 1,
            ],
            [
                'name'                => 'الخطة الأساسية',
                'description'         => 'خطة شهرية للفروع النشطة',
                'price'               => 99.00,
                'billing_cycle'       => 'monthly',
                'trial_days'          => 14,
                'max_products'        => 100,
                'commission_discount' => 2.00,
                'features'            => ['basic_support' => true, 'analytics' => 'standard', 'priority_support' => false],
                'is_active'           => true,
                'position'            => 2,
            ],
            [
                'name'                => 'الخطة المتقدمة',
                'description'         => 'مزايا متقدمة وتحليلات شاملة',
                'price'               => 249.00,
                'billing_cycle'       => 'monthly',
                'trial_days'          => 14,
                'max_products'        => 500,
                'commission_discount' => 5.00,
                'features'            => ['priority_support' => true, 'analytics' => 'advanced', 'custom_domain' => true],
                'is_active'           => true,
                'position'            => 3,
            ],
            [
                'name'                => 'الخطة الاحترافية',
                'description'         => 'للشركات والمتاجر الكبيرة',
                'price'               => 499.00,
                'billing_cycle'       => 'monthly',
                'trial_days'          => 14,
                'max_products'        => null,
                'commission_discount' => 10.00,
                'features'            => [
                    'priority_support' => true,
                    'analytics'        => 'enterprise',
                    'custom_domain'    => true,
                    'dedicated_manager'=> true,
                ],
                'is_active'           => true,
                'position'            => 4,
            ],
            [
                'name'                => 'الخطة السنوية',
                'description'         => 'دفع سنوي بخصم 20%',
                'price'               => 1999.00,
                'billing_cycle'       => 'yearly',
                'trial_days'          => 30,
                'max_products'        => null,
                'commission_discount' => 10.00,
                'features'            => [
                    'priority_support' => true,
                    'analytics'        => 'enterprise',
                    'custom_domain'    => true,
                    'dedicated_manager'=> true,
                ],
                'is_active'           => true,
                'position'            => 5,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::firstOrCreate(
                ['name' => $plan['name']],
                $plan
            );
        }

        $this->command->info('✅ Subscription plans: ' . SubscriptionPlan::count());
}
    }