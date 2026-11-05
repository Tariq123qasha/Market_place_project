<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BannerSeeder extends Seeder
{
    /**
     * 8 بنرات احترافية بصور حقيقية (placehold.co)
     */
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');

        $bannersData = [
            // ══════════════════════════════════════════════════════════════
            // 1) Home Hero - Summer Sale
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '🚀 توصيل مجاني للطلبات فوق 200 ريال',
                'subtitle'      => 'تسوّق الآن واستمتع بشحن مجاني',
                'description'   => 'شحن مجاني تلقائي على جميع الطلبات فوق 200 ريال',
                'desktop_color' => '4f46e5',
                'link_url'      => '/products',
                'link_type'     => 'internal',
                'button_text'   => 'تسوق الآن',
                'button_style'  => 'primary',
                'placement'     => 'home_hero',
                'size'          => 'full_width',
                'position'      => 1,
                'days_active'   => 30,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 2) Home Hero - Summer Sale 50%
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '🎉 عروض الصيف تصل إلى 50%',
                'subtitle'      => 'استخدم كود SUMMER20',
                'description'   => 'تخفيضات ضخمة على جميع الفئات',
                'desktop_color' => 'ef4444',
                'link_url'      => '/products?sort=discount',
                'link_type'     => 'internal',
                'button_text'   => 'اكتشف العروض',
                'button_style'  => 'secondary',
                'placement'     => 'home_hero',
                'size'          => 'full_width',
                'position'      => 2,
                'days_active'   => 30,
                'max_impressions' => 10000,
            ],

            // ══════════════════════════════════════════════════════════════
            // 3) Sidebar - Mobile App
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '📱 حمّل تطبيقنا',
                'subtitle'      => 'متوفر على iOS و Android',
                'description'   => 'تجربة تسوق أسرع وأسهل',
                'desktop_color' => '10b981',
                'link_url'      => '/app-download',
                'link_type'     => 'internal',
                'button_text'   => 'حمّل الآن',
                'button_style'  => 'primary',
                'placement'     => 'sidebar',
                'size'          => 'square',
                'position'      => 1,
                'days_active'   => null,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 4) Sidebar - Loyalty Program
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '⭐ انضم لبرنامج الولاء',
                'subtitle'      => 'اكسب نقاط مع كل عملية شراء',
                'description'   => 'نقاط قابلة للاستبدال بخصومات',
                'desktop_color' => 'f59e0b',
                'link_url'      => '/loyalty',
                'link_type'     => 'internal',
                'button_text'   => 'اعرف المزيد',
                'button_style'  => 'secondary',
                'placement'     => 'sidebar',
                'size'          => 'vertical',
                'position'      => 2,
                'days_active'   => null,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 5) Home Secondary - Laptops Promo
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '💻 خصم 25% على اللابتوبات',
                'subtitle'      => 'عرض خاص لفترة محدودة',
                'description'   => 'أحدث الموديلات بأسعار منافسة',
                'desktop_color' => '6366f1',
                'link_url'      => '/products?category=laptops',
                'link_type'     => 'category',
                'button_text'   => 'تسوق الآن',
                'button_style'  => 'primary',
                'placement'     => 'home_secondary',
                'size'          => 'half_width',
                'position'      => 1,
                'days_active'   => 14,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 6) Home Secondary - Fashion Collection
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '🛍️ أحدث صيحات الموضة',
                'subtitle'      => 'تشكيلة واسعة من الأزياء',
                'description'   => 'ملابس رجالية ونسائية وأطفال',
                'desktop_color' => 'ec4899',
                'link_url'      => '/products?category=fashion',
                'link_type'     => 'category',
                'button_text'   => 'اكتشف المجموعة',
                'button_style'  => 'primary',
                'placement'     => 'home_secondary',
                'size'          => 'half_width',
                'position'      => 2,
                'days_active'   => null,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 7) Search Top - Deals
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '🔍 ابحث عن أفضل العروض',
                'subtitle'      => 'آلاف المنتجات بأسعار لا تقبل المنافسة',
                'description'   => null,
                'desktop_color' => '06b6d4',
                'link_url'      => '/products',
                'link_type'     => 'internal',
                'button_text'   => 'ابدأ التسوق',
                'button_style'  => 'primary',
                'placement'     => 'search_top',
                'size'          => 'horizontal',
                'position'      => 1,
                'days_active'   => 60,
                'max_impressions' => null,
            ],

            // ══════════════════════════════════════════════════════════════
            // 8) Footer - Customer Service
            // ══════════════════════════════════════════════════════════════
            [
                'title'         => '💬 خدمة العملاء على مدار الساعة',
                'subtitle'      => 'نحن هنا لمساعدتك',
                'description'   => 'تواصل معنا عبر الدردشة أو الهاتف',
                'desktop_color' => '8b5cf6',
                'link_url'      => '/contact',
                'link_type'     => 'internal',
                'button_text'   => 'تواصل معنا',
                'button_style'  => 'secondary',
                'placement'     => 'footer',
                'size'          => 'horizontal',
                'position'      => 1,
                'days_active'   => null,
                'max_impressions' => null,
            ],
        ];

        DB::transaction(function () use ($bannersData, $adminId) {
            foreach ($bannersData as $data) {
                $slug = md5($data['title']);

                $exists = Banner::where('title', $data['title'])
                    ->where('placement', $data['placement'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $color = $data['desktop_color'];
                $text = urlencode(mb_substr($data['title'], 0, 20));

                Banner::create([
                    'title'                => $data['title'],
                    'subtitle'             => $data['subtitle'],
                    'description'          => $data['description'],
                    'image_url_desktop'    => "https://placehold.co/1600x500/{$color}/ffffff?text={$text}",
                    'image_url_tablet'     => "https://placehold.co/1000x400/{$color}/ffffff?text={$text}",
                    'image_url_mobile'     => "https://placehold.co/600x600/{$color}/ffffff?text={$text}",
                    'image_alt_text'       => strip_tags($data['title']),
                    'link_url'             => $data['link_url'],
                    'link_type'            => $data['link_type'],
                    'link_target'          => '_self',
                    'button_text'          => $data['button_text'],
                    'button_style'         => $data['button_style'],
                    'placement'            => $data['placement'],
                    'position'             => $data['position'],
                    'size'                 => $data['size'],
                    'starts_at'            => now(),
                    'expires_at'           => $data['days_active'] ? now()->addDays($data['days_active']) : null,
                    'is_active'            => true,
                    'target_countries'     => null,
                    'target_cities'        => null,
                    'target_devices'       => null,
                    'target_customer_segments' => null,
                    'max_impressions'      => $data['max_impressions'],
                    'max_clicks'           => null,
                    'impressions_count'    => 0,
                    'clicks_count'         => 0,
                    'created_by'           => $adminId,
                    'branch_ad_purchase_id'=> null,
                ]);
            }
        });

        $this->reportSummary();
    }

    private function reportSummary(): void
    {
        $this->command->info('✅ Banners seeded: ' . Banner::count());
        $this->command->table(
            ['Placement', 'Count'],
            Banner::selectRaw('placement, COUNT(*) as total')
                ->groupBy('placement')
                ->get()
                ->map(fn($r) => [$r->placement, $r->total])
                ->toArray()
        );
    }
}