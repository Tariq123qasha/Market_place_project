<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * 30 علامة تجارية موزعة على الفئات
     */
    public function run(): void
    {
        $brands = [
            // ═══════════════════════════════════════════════════════════
            // إلكترونيات
            // ═══════════════════════════════════════════════════════════
            ['name' => 'Apple',          'description' => 'شركة آبل الأمريكية — رائدة في الإلكترونيات الاستهلاكية', 'is_featured' => true],
            ['name' => 'Samsung',        'description' => 'شركة سامسونج الكورية — إلكترونيات وأجهزة منزلية', 'is_featured' => true],
            ['name' => 'Xiaomi',         'description' => 'شركة شاومي الصينية — هواتف وإكسسوارات ذكية', 'is_featured' => false],
            ['name' => 'Huawei',         'description' => 'شركة هواوي الصينية — معدات اتصالات وهواتف', 'is_featured' => false],
            ['name' => 'Dell',           'description' => 'شركة ديل الأمريكية — حواسيب وملحقاتها', 'is_featured' => false],
            ['name' => 'HP',             'description' => 'شركة إتش بي الأمريكية — طابعات وحواسيب', 'is_featured' => false],
            ['name' => 'Lenovo',         'description' => 'شركة لينوفو الصينية — حواسيب وأجهزة لوحية', 'is_featured' => false],
            ['name' => 'Asus',           'description' => 'شركة أسوس التايوانية — حواسيب ولوحات أم', 'is_featured' => false],
            ['name' => 'LG',             'description' => 'شركة إل جي الكورية — إلكترونيات وأجهزة منزلية', 'is_featured' => false],
            ['name' => 'Sony',           'description' => 'شركة سوني اليابانية — إلكترونيات وألعاب', 'is_featured' => true],
            ['name' => 'Bose',           'description' => 'شركة بوز الأمريكية — أنظمة صوتية فاخرة', 'is_featured' => false],
            ['name' => 'JBL',            'description' => 'شركة جي بي إل الأمريكية — سماعات ومكبرات صوت', 'is_featured' => false],

            // ═══════════════════════════════════════════════════════════
            // أزياء ورياضة
            // ═══════════════════════════════════════════════════════════
            ['name' => 'Nike',           'description' => 'شركة نايكي الأمريكية — أحذية وملابس رياضية', 'is_featured' => true],
            ['name' => 'Adidas',         'description' => 'شركة أديداس الألمانية — ملابس وأحذية رياضية', 'is_featured' => true],
            ['name' => 'Puma',           'description' => 'شركة بوما الألمانية — ملابس رياضية', 'is_featured' => false],
            ['name' => 'Levi\'s',        'description' => 'شركة ليفايس الأمريكية — جينز وملابس كاجوال', 'is_featured' => false],
            ['name' => 'Zara',           'description' => 'شركة زارا الإسبانية — أزياء عصرية', 'is_featured' => false],
            ['name' => 'H&M',            'description' => 'شركة إتش آند إم السويدية — أزياء شعبية', 'is_featured' => false],
            ['name' => 'Gucci',          'description' => 'دار غوتشي الإيطالية — أزياء فاخرة', 'is_featured' => true],
            ['name' => 'Prada',          'description' => 'دار برادا الإيطالية — أزياء فاخرة', 'is_featured' => false],
            ['name' => 'Clarks',         'description' => 'شركة كلاركس البريطانية — أحذية رسمية', 'is_featured' => false],

            // ═══════════════════════════════════════════════════════════
            // منزل
            // ═══════════════════════════════════════════════════════════
            ['name' => 'Whirlpool',      'description' => 'شركة ويرلبول الأمريكية — أجهزة منزلية', 'is_featured' => false],
            ['name' => 'Bosch',          'description' => 'شركة بوش الألمانية — أجهزة منزلية احترافية', 'is_featured' => false],
            ['name' => 'Philips',        'description' => 'شركة فيليبس الهولندية — إلكترونيات منزلية', 'is_featured' => false],
            ['name' => 'Tefal',          'description' => 'شركة تيفال الفرنسية — أواني طهي', 'is_featured' => false],

            // ═══════════════════════════════════════════════════════════
            // جمال
            // ═══════════════════════════════════════════════════════════
            ['name' => 'Dior',           'description' => 'دار ديور الفرنسية — عطور وأزياء فاخرة', 'is_featured' => true],
            ['name' => 'Chanel',         'description' => 'دار شانيل الفرنسية — عطور ومستحضرات فاخرة', 'is_featured' => true],
            ['name' => 'Tom Ford',       'description' => 'توم فورد الأمريكية — عطور فاخرة', 'is_featured' => false],
            ['name' => 'Armani',         'description' => 'دار أرماني الإيطالية — أزياء وعطور', 'is_featured' => false],
            ['name' => 'Versace',        'description' => 'دار فيرساتشي الإيطالية — أزياء وعطور', 'is_featured' => false],
        ];

        foreach ($brands as $idx => $data) {
            $slug = Str::slug($data['name']);
            if (empty($slug)) {
                $slug = 'brand-' . strtolower(substr(md5($data['name']), 0, 10));
            }

            // Ensure uniqueness
            $base = $slug;
            $i = 1;
            while (Brand::where('slug', $slug)->where('name', '!=', $data['name'])->exists()) {
                $slug = $base . '-' . $i++;
            }

            Brand::firstOrCreate(
                ['name' => $data['name']],
                [
                    'slug'              => $slug,
                    'description'       => $data['description'],
                    'short_description' => mb_substr($data['description'], 0, 100),
                    'logo_url'          => "https://placehold.co/200x200/6366f1/ffffff?text=" . urlencode($data['name']),
                    'website'           => 'https://' . strtolower(str_replace(' ', '', $data['name'])) . '.com',
                    'is_active'         => true,
                    'is_featured'       => $data['is_featured'],
                    'position'          => $idx + 1,
                ]
            );
        }

        $this->command->info('✅ Brands: ' . Brand::count()
            . ' (' . Brand::where('is_featured', true)->count() . ' featured)');
    }
}