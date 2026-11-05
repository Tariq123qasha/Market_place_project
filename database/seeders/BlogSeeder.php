<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');

        // ═══════════════════════════════════════════════════════════
        // 1) Categories
        // ═══════════════════════════════════════════════════════════
        $categories = [
            ['name' => 'أخبار المنصة', 'slug' => 'news'],
            ['name' => 'نصائح التسوق', 'slug' => 'shopping-tips'],
            ['name' => 'تقنية', 'slug' => 'technology'],
        ];

        $categoryModels = [];
        foreach ($categories as $i => $cat) {
            $categoryModels[$cat['slug']] = BlogCategory::firstOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name'       => $cat['name'],
                    'is_active'  => true,
                    'position'   => $i + 1,
                ]
            );
        }

        // ═══════════════════════════════════════════════════════════
        // 2) Tags
        // ═══════════════════════════════════════════════════════════
        $tags = ['عروض', 'خصومات', 'تسوق', 'إلكترونيات', 'أزياء', 'توصيل'];
        $tagModels = [];
        foreach ($tags as $tagName) {
            $tagModels[] = BlogTag::firstOrCreate(
                ['slug' => Str::slug($tagName) ?: 'tag-' . md5($tagName)],
                ['name' => $tagName]
            );
        }

        // ═══════════════════════════════════════════════════════════
        // 3) Posts
        // ═══════════════════════════════════════════════════════════
        $posts = [
            [
                'title'        => 'إطلاق عروض الصيف الكبرى 2024',
                'slug'         => 'summer-sale-2024',
                'category'     => 'news',
                'excerpt'      => 'خصومات تصل إلى 50% على جميع المنتجات',
                'content'      => '<p>يسرنا الإعلان عن إطلاق عروض الصيف الكبرى بخصومات تصل إلى 50% على مجموعة واسعة من المنتجات.</p><p>استخدم كود <strong>SUMMER20</strong> للحصول على خصم إضافي 20%.</p><h3>تفاصيل العرض</h3><ul><li>يبدأ: 1 يونيو 2024</li><li>ينتهي: 30 يونيو 2024</li><li>يشمل جميع الفئات</li></ul>',
                'tags'         => ['عروض', 'خصومات'],
            ],
            [
                'title'        => '10 نصائح لشراء هاتف ذكي جديد',
                'slug'         => 'smartphone-buying-tips',
                'category'     => 'shopping-tips',
                'excerpt'      => 'دليل شامل لاختيار أفضل هاتف يناسب احتياجاتك',
                'content'      => '<p>اختيار هاتف ذكي جديد قد يكون مهمة صعبة. إليك 10 نصائح:</p><ol><li>حدد ميزانيتك أولاً</li><li>حدد احتياجاتك الأساسية</li><li>قارن المواصفات</li><li>اقرأ المراجعات</li><li>تحقق من دعم التحديثات</li><li>البطارية هي الأهم</li><li>جودة الكاميرا</li><li>حجم الشاشة</li><li>سعة التخزين</li><li>الضمان</li></ol>',
                'tags'         => ['إلكترونيات', 'نصائح'],
            ],
            [
                'title'        => 'أفضل 5 هواتف في 2024',
                'slug'         => 'best-phones-2024',
                'category'     => 'technology',
                'excerpt'      => 'قائمة بأفضل الهواتف الذكية لهذا العام',
                'content'      => '<p>قائمة بأفضل الهواتف الذكية في 2024:</p><ol><li><strong>iPhone 15 Pro Max</strong> — أفضل تجربة iOS</li><li><strong>Samsung Galaxy S24 Ultra</strong> — أفضل شاشة وقلم</li><li><strong>Xiaomi 14 Pro</strong> — أفضل قيمة مقابل السعر</li><li><strong>Google Pixel 8 Pro</strong> — أفضل كاميرا</li><li><strong>OnePlus 12</strong> — أداء سريع</li></ol>',
                'tags'         => ['إلكترونيات', 'تقنية'],
            ],
            [
                'title'        => 'كيف تختار ملابسك حسب الموسم؟',
                'slug'         => 'seasonal-clothing-guide',
                'category'     => 'shopping-tips',
                'excerpt'      => 'دليل اختيار الملابس المناسبة لكل موسم',
                'content'      => '<h3>الصيف</h3><p>اختر الأقمشة الخفيفة مثل القطن والكتان بألوان فاتحة.</p><h3>الشتاء</h3><p>الصوف والجلد والطبقات المتعددة.</p><h3>الربيع والخريف</h3><p>ملابس متوسطة + طبقات قابلة للإزالة.</p>',
                'tags'         => ['أزياء', 'نصائح'],
            ],
            [
                'title'        => 'خدمة التوصيل السريع الآن متاحة',
                'slug'         => 'express-delivery-now-available',
                'category'     => 'news',
                'excerpt'      => 'توصيل في نفس اليوم للرياض وجدة والدمام',
                'content'      => '<p>يسرنا إعلان إطلاق خدمة التوصيل السريع:</p><ul><li>توصيل في نفس اليوم</li><li>متاح في: الرياض، جدة، الدمام</li><li>رسوم إضافية: 25 ريال</li></ul>',
                'tags'         => ['توصيل', 'أخبار'],
            ],
        ];

        foreach ($posts as $i => $postData) {
            $category = $categoryModels[$postData['category']] ?? null;

            $post = BlogPost::firstOrCreate(
                ['slug' => $postData['slug']],
                [
                    'title'            => $postData['title'],
                    'content'          => $postData['content'],
                    'excerpt'          => $postData['excerpt'],
                    'featured_image'   => 'https://placehold.co/800x400/4f46e5/ffffff?text=' . urlencode(mb_substr($postData['title'], 0, 20)),
                    'status'           => 'published',
                    'published_at'     => now()->subDays(30 - $i * 5),
                    'category_id'      => $category?->id,
                    'meta_title'       => $postData['title'] . ' — منصتي',
                    'meta_description' => $postData['excerpt'],
                    'views_count'      => rand(100, 5000),
                    'is_featured'      => $i < 2,
                    'created_by'       => $adminId,
                ]
            );

            // Attach tags
            if (!$post->tags()->exists()) {
                $tagIds = collect($tagModels)
                    ->filter(fn($t) => in_array($t->name, $postData['tags'] ?? []))
                    ->pluck('id')
                    ->toArray();

                if (!empty($tagIds)) {
                    $post->tags()->sync($tagIds);
                }
            }
        }

        $this->command->info('✅ Blog categories: ' . BlogCategory::count());
        $this->command->info('✅ Blog tags: ' . BlogTag::count());
        $this->command->info('✅ Blog posts: ' . BlogPost::count());
    }
}