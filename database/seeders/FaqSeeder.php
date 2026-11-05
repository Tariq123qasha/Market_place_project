<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\FaqSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            [
                'name' => 'الطلبات',
                'icon' => 'fa-shopping-bag',
                'faqs' => [
                    [
                        'question' => 'كيف أتابع طلبي؟',
                        'answer'   => 'يمكنك متابعة طلبك من صفحة "طلباتي" في حسابك، أو عبر رابط التتبع المرسل إليك في البريد الإلكتروني بعد شحن الطلب.',
                    ],
                    [
                        'question' => 'هل يمكنني إلغاء طلبي؟',
                        'answer'   => 'نعم، يمكنك إلغاء الطلب قبل الشحن من صفحة تفاصيل الطلب. بعد الشحن يتطلب الإلغاء التواصل مع خدمة العملاء.',
                    ],
                    [
                        'question' => 'كم تستغرق مدة التجهيز؟',
                        'answer'   => 'عادة 1-2 أيام عمل. المتاجر المميزة قد تجهز الطلب في نفس اليوم.',
                    ],
                ],
            ],
            [
                'name' => 'الدفع',
                'icon' => 'fa-credit-card',
                'faqs' => [
                    [
                        'question' => 'ما طرق الدفع المتاحة؟',
                        'answer'   => 'نقبل البطاقات الائتمانية (مدى، فيزا، ماستركارد)، المحفظة الإلكترونية، والدفع عند الاستلام.',
                    ],
                    [
                        'question' => 'هل بياناتي آمنة؟',
                        'answer'   => 'نعم، نستخدم تشفير SSL 256-bit لحماية جميع البيانات، ولا نحفظ معلومات البطاقة على خوادمنا.',
                    ],
                    [
                        'question' => 'كيف أسترد المبلغ؟',
                        'answer'   => 'بعد الموافقة على الإرجاع، يتم الاسترداد تلقائياً إلى نفس وسيلة الدفع الأصلية خلال 3-5 أيام عمل.',
                    ],
                ],
            ],
            [
                'name' => 'الشحن والتوصيل',
                'icon' => 'fa-truck',
                'faqs' => [
                    [
                        'question' => 'كم تستغرق مدة التوصيل؟',
                        'answer'   => 'الرياض وجدة والدمام: 1-2 يوم. باقي المدن: 3-5 أيام عمل.',
                    ],
                    [
                        'question' => 'هل يوجد شحن مجاني؟',
                        'answer'   => 'نعم، شحن مجاني للطلبات فوق 200 ريال سعودي.',
                    ],
                    [
                        'question' => 'هل يمكنني تتبع الشحنة؟',
                        'answer'   => 'نعم، بعد شحن الطلب سيصلك رقم التتبع عبر البريد الإلكتروني. يمكنك أيضاً تتبع الشحنة من صفحة تفاصيل الطلب.',
                    ],
                ],
            ],
        ];

        foreach ($sections as $i => $sectionData) {
            $section = FaqSection::firstOrCreate(
                ['slug' => Str::slug($sectionData['name']) ?: 'faq-section-' . ($i + 1)],
                [
                    'name'       => $sectionData['name'],
                    'icon_class' => $sectionData['icon'],
                    'is_active'  => true,
                    'position'   => $i + 1,
                ]
            );

            foreach ($sectionData['faqs'] as $j => $faqData) {
                Faq::firstOrCreate(
                    [
                        'section_id' => $section->id,
                        'question'   => $faqData['question'],
                    ],
                    [
                        'answer'    => $faqData['answer'],
                        'position'  => $j + 1,
                        'is_active' => true,
                    ]
                );
            }
        }

        $this->command->info('✅ FAQ sections: ' . FaqSection::count());
        $this->command->info('✅ FAQs: ' . Faq::count());
    }
}