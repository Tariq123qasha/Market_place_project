<?php

namespace Database\Seeders;

use App\Models\ReturnReason;
use Illuminate\Database\Seeder;

class ReturnReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            [
                'reason_ar'                => 'المنتج معيب / لا يعمل',
                'reason_en'                => 'Defective / Not working',
                'category'                 => 'defective',
                'requires_images'          => true,
                'requires_inspection'      => true,
                'refund_shipping'          => true,
                'return_shipping_paid_by'  => 'branch',
                'max_days_from_delivery'   => 15,
                'position'                 => 1,
            ],
            [
                'reason_ar'                => 'منتج خاطئ (اللون/الموديل)',
                'reason_en'                => 'Wrong item received',
                'category'                 => 'wrong_item',
                'requires_images'          => true,
                'requires_inspection'      => false,
                'refund_shipping'          => true,
                'return_shipping_paid_by'  => 'branch',
                'max_days_from_delivery'   => 15,
                'position'                 => 2,
            ],
            [
                'reason_ar'                => 'المنتج لا يطابق الوصف',
                'reason_en'                => 'Not as described',
                'category'                 => 'not_as_described',
                'requires_images'          => true,
                'requires_inspection'      => false,
                'refund_shipping'          => true,
                'return_shipping_paid_by'  => 'branch',
                'max_days_from_delivery'   => 15,
                'position'                 => 3,
            ],
            [
                'reason_ar'                => 'تغيير رأي',
                'reason_en'                => 'Changed mind',
                'category'                 => 'changed_mind',
                'requires_images'          => false,
                'requires_inspection'      => false,
                'refund_shipping'          => false,
                'return_shipping_paid_by'  => 'customer',
                'max_days_from_delivery'   => 7,
                'position'                 => 4,
            ],
            [
                'reason_ar'                => 'تأخر التسليم',
                'reason_en'                => 'Late delivery',
                'category'                 => 'late_delivery',
                'requires_images'          => false,
                'requires_inspection'      => false,
                'refund_shipping'          => true,
                'return_shipping_paid_by'  => 'branch',
                'max_days_from_delivery'   => 30,
                'position'                 => 5,
            ],
            [
                'reason_ar'                => 'المنتج تلف أثناء الشحن',
                'reason_en'                => 'Damaged in shipping',
                'category'                 => 'defective',
                'requires_images'          => true,
                'requires_inspection'      => true,
                'refund_shipping'          => true,
                'return_shipping_paid_by'  => 'branch',
                'max_days_from_delivery'   => 3,
                'position'                 => 6,
            ],
            [
                'reason_ar'                => 'أخرى',
                'reason_en'                => 'Other',
                'category'                 => 'other',
                'requires_images'          => false,
                'requires_inspection'      => false,
                'refund_shipping'          => false,
                'return_shipping_paid_by'  => 'customer',
                'max_days_from_delivery'   => 15,
                'position'                 => 99,
            ],
        ];

        foreach ($reasons as $reason) {
            ReturnReason::firstOrCreate(
                ['reason_ar' => $reason['reason_ar']],
                array_merge($reason, ['is_active' => true])
            );
        }

        $this->command->info('✅ Return reasons: ' . ReturnReason::count());
    }
}