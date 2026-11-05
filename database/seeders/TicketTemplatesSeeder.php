<?php

namespace Database\Seeders;

use App\Models\TicketTemplate;
use Illuminate\Database\Seeder;

class TicketTemplatesSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name'       => 'رد ترحيبي',
                'content'    => 'مرحباً، شكراً لتواصلك معنا. سنراجع استفسارك ونرد عليك في أقرب وقت ممكن.',
                'department' => 'general',
            ],
            [
                'name'       => 'طلب معلومات إضافية',
                'content'    => 'نحتاج بعض المعلومات الإضافية لحل مشكلتك. يرجى تزويدنا برقم الطلب وتفاصيل إضافية.',
                'department' => null,
            ],
            [
                'name'       => 'إغلاق تذكرة',
                'content'    => 'تم حل المشكلة بنجاح. إذا كنت بحاجة إلى مساعدة إضافية، لا تتردد في فتح تذكرة جديدة.',
                'department' => null,
            ],
            [
                'name'       => 'تأكيد استلام الطلب',
                'content'    => 'تأكيد استلام طلبك رقم #__ORDER_ID__. سيتم تجهيزه وشحنه خلال 24 ساعة.',
                'department' => 'orders',
            ],
            [
                'name'       => 'تأكيد الاسترداد',
                'content'    => 'تمت معالجة طلب الاسترداد الخاص بك. سيتم إضافة المبلغ إلى حسابك خلال 3-5 أيام عمل.',
                'department' => 'payments',
            ],
            [
                'name'       => 'تأكيد الشحن',
                'content'    => 'تم شحن طلبك. رقم التتبع: __TRACKING_NUMBER__. يمكنك متابعته عبر الموقع.',
                'department' => 'shipping',
            ],
        ];

        foreach ($templates as $template) {
            TicketTemplate::firstOrCreate(
                ['name' => $template['name']],
                [
                    'content'    => $template['content'],
                    'department' => $template['department'],
                    'use_count'  => 0,
                    'is_active'  => true,
                    'created_by' => null,
                ]
            );
        }

        $this->command->info('✅ Ticket templates: ' . TicketTemplate::count());
    }
}