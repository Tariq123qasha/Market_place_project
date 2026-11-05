<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');

        $pages = [
            [
                'slug'            => 'about',
                'title'           => 'من نحن',
                'content'         => '<h2>من نحن</h2><p>نحن منصة تجارة إلكترونية رائدة في المملكة العربية السعودية، نقدم تجربة تسوق فريدة تجمع بين الجودة والسرعة في التوصيل.</p><p>تأسست المنصة عام 2024 لخدمة العملاء والمتاجر في جميع أنحاء المملكة.</p>',
                'excerpt'         => 'تعرف على منصتنا ورؤيتنا',
                'meta_title'      => 'من نحن — منصتي',
                'meta_description'=> 'تعرف على منصة التجارة الإلكترونية الرائدة',
                'is_system_page'  => false,
                'position'        => 1,
            ],
            [
                'slug'            => 'contact',
                'title'           => 'اتصل بنا',
                'content'         => '<h2>اتصل بنا</h2><p>نحن هنا لخدمتك:</p><ul><li>📧 البريد: info@platform.com</li><li>📞 الهاتف: +966500000000</li><li>📍 العنوان: الرياض، المملكة العربية السعودية</li></ul>',
                'excerpt'         => 'تواصل معنا',
                'meta_title'      => 'اتصل بنا — منصتي',
                'meta_description'=> 'طرق التواصل معنا',
                'is_system_page'  => false,
                'position'        => 2,
            ],
            [
                'slug'            => 'privacy',
                'title'           => 'سياسة الخصوصية',
                'content'         => '<h2>سياسة الخصوصية</h2><p>نحن نحترم خصوصيتك ونلتزم بحماية بياناتك الشخصية.</p><h3>البيانات التي نجمعها</h3><ul><li>الاسم والبريد الإلكتروني</li><li>رقم الهاتف والعنوان</li><li>سجل المعاملات</li></ul><h3>كيف نستخدم بياناتك</h3><p>نستخدم بياناتك لتحسين خدماتنا وتقديم تجربة مخصصة لك.</p>',
                'excerpt'         => 'كيف نحمي بياناتك',
                'meta_title'      => 'سياسة الخصوصية — منصتي',
                'meta_description'=> 'سياسة الخصوصية وحماية البيانات',
                'is_system_page'  => true,
                'position'        => 3,
            ],
            [
                'slug'            => 'terms',
                'title'           => 'الشروط والأحكام',
                'content'         => '<h2>الشروط والأحكام</h2><p>باستخدامك للمنصة فإنك توافق على هذه الشروط.</p><h3>حساب المستخدم</h3><p>أنت مسؤول عن الحفاظ على سرية بيانات حسابك.</p><h3>الطلبات والدفع</h3><p>يجب أن تكون جميع البيانات المقدمة صحيحة ودقيقة.</p>',
                'excerpt'         => 'شروط استخدام المنصة',
                'meta_title'      => 'الشروط والأحكام — منصتي',
                'meta_description'=> 'الشروط والأحكام',
                'is_system_page'  => true,
                'position'        => 4,
            ],
            [
                'slug'            => 'shipping-policy',
                'title'           => 'سياسة الشحن',
                'content'         => '<h2>سياسة الشحن</h2><p>نشحن إلى جميع مناطق المملكة العربية السعودية.</p><h3>مدة التوصيل</h3><ul><li>الرياض وجدة والدمام: 1-2 يوم</li><li>باقي المدن: 3-5 أيام</li></ul><h3>رسوم الشحن</h3><p>25 ريال للطلبات أقل من 200 ريال. شحن مجاني للطلبات فوق 200 ريال.</p>',
                'excerpt'         => 'تفاصيل الشحن والتوصيل',
                'meta_title'      => 'سياسة الشحن — منصتي',
                'meta_description'=> 'معلومات الشحن والتوصيل',
                'is_system_page'  => false,
                'position'        => 5,
            ],
            [
                'slug'            => 'return-policy',
                'title'           => 'سياسة الاسترجاع',
                'content'         => '<h2>سياسة الاسترجاع</h2><p>يمكنك إرجاع المنتج خلال 15 يوماً من الاستلام.</p><h3>شروط الإرجاع</h3><ul><li>المنتج في حالته الأصلية</li><li>وجود فاتورة الشراء</li><li>عدم استخدام المنتج</li></ul><h3>الاسترداد</h3><p>يتم الاسترداد خلال 3-5 أيام عمل.</p>',
                'excerpt'         => 'شروط إرجاع المنتجات',
                'meta_title'      => 'سياسة الاسترجاع — منصتي',
                'meta_description'=> 'شروط الإرجاع والاسترداد',
                'is_system_page'  => false,
                'position'        => 6,
            ],
        ];

        foreach ($pages as $page) {
            Page::firstOrCreate(
                ['slug' => $page['slug']],
                array_merge($page, [
                    'status'       => 'published',
                    'published_at' => now(),
                    'created_by'   => $adminId,
                ])
            );
        }

        $this->command->info('✅ Pages: ' . Page::count());
    }
}