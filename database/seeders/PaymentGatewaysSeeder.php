<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class PaymentGatewaysSeeder extends Seeder
{
    public function run(): void
    {
        $gateways = [
            [
                'code'         => 'cod',
                'name'         => 'COD',
                'display_name' => 'الدفع عند الاستلام',
                'description'  => 'ادفع نقداً عند استلام الطلب',
                'logo_url'     => null,
                'is_active'    => true,
                'is_sandbox'   => false,
                'position'     => 0,
                'percentage_fee' => 0,
                'fixed_fee'    => 0,
                'fee_applied_to'=> 'customer',
                'supported_currencies' => ['SAR'],
                'supported_countries'  => ['SA'],
            ],
            [
                'code'         => 'moyasar',
                'name'         => 'Moyasar',
                'display_name' => 'بطاقة ائتمانية (Moyasar)',
                'description'  => 'بوابة دفع سعودية — تدعم مدى، فيزا، ماستركارد',
                'logo_url'     => null,
                'is_active'    => true,
                'is_sandbox'   => true,
                'position'     => 1,
                'percentage_fee' => 2.5,
                'fixed_fee'    => 0,
                'fee_applied_to'=> 'branch',
                'supported_currencies' => ['SAR'],
                'supported_countries'  => ['SA'],
            ],
            [
                'code'         => 'hyperpay',
                'name'         => 'HyperPay',
                'display_name' => 'بطاقة ائتمانية (HyperPay)',
                'description'  => 'بوابة دفع شاملة — تدعم مدى و 3DS',
                'logo_url'     => null,
                'is_active'    => false,
                'is_sandbox'   => true,
                'position'     => 2,
                'percentage_fee' => 2.5,
                'fixed_fee'    => 0,
                'fee_applied_to'=> 'branch',
                'supported_currencies' => ['SAR'],
                'supported_countries'  => ['SA'],
            ],
            [
                'code'         => 'tap',
                'name'         => 'Tap Payments',
                'display_name' => 'بطاقة ائتمانية (Tap)',
                'description'  => 'بوابة دفع إقليمية — تدعم مدى و KNET',
                'logo_url'     => null,
                'is_active'    => false,
                'is_sandbox'   => true,
                'position'     => 3,
                'percentage_fee' => 2.75,
                'fixed_fee'    => 0,
                'fee_applied_to'=> 'branch',
                'supported_currencies' => ['SAR', 'AED'],
                'supported_countries'  => ['SA', 'AE'],
            ],
            [
                'code'         => 'paytabs',
                'name'         => 'PayTabs',
                'display_name' => 'بطاقة ائتمانية (PayTabs)',
                'description'  => 'بوابة دفع إقليمية — تدعم مدى',
                'logo_url'     => null,
                'is_active'    => false,
                'is_sandbox'   => true,
                'position'     => 4,
                'percentage_fee' => 2.85,
                'fixed_fee'    => 0,
                'fee_applied_to'=> 'branch',
                'supported_currencies' => ['SAR'],
                'supported_countries'  => ['SA'],
            ],
        ];

        foreach ($gateways as $gateway) {
            PaymentGateway::firstOrCreate(
                ['code' => $gateway['code']],
                $gateway
            );
        }

        $this->command->info('✅ Payment gateways: ' . PaymentGateway::count());
    }
}