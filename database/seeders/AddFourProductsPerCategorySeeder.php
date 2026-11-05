<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Branch;
use App\Models\Store;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class AddFourProductsPerCategorySeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('ar_SA');

        // ═══════════════════════════════════════════════════════════════
        // 1. قاموس المنتجات الواقعية بناءً على اسم التصنيف
        // ═══════════════════════════════════════════════════════════════
        $productDictionary = [
            'جوال' => ['آيفون 15 برو ماكس', 'سامسونج جالاكسي S24 ألترا', 'شاومي 14 برو', 'هواوي P60 برو'],
            'الكترونيات' => ['لابتوب ماك بوك برو', 'سماعات سوني للعزل', 'شاشة سامسونج سمارت 65 بوصة', 'ساعة أبل الجيل التاسع'],
            'لابتوب' => ['لابتوب ديل XPS 15', 'لينوفو ثينك باد', 'أتش بي سبيكتر', 'أسوس روج للألعاب'],
            'ملابس' => ['قميص قطن كلاسيك', 'بنطال جينز ضيق', 'تيشيرت رياضي', 'جاكيت جلد طبيعي'],
            'أزياء' => ['فستان سهرة مطرز', 'عباية سوداء كلاسيكية', 'بدلة رسمية رجالية', 'حقيبة يد جلدية'],
            'أحذية' => ['حذاء نايك الرياضي', 'حذاء كاجوال جلد', 'بوت شتوي', 'صندل صيفي مريح'],
            'أغذية' => ['أرز بسمتي فاخر 5كجم', 'زيت زيتون بكر ممتاز', 'تمر سكري ملكي', 'قهوة عربية بالزعفران'],
            'مطبخ' => ['طقم قدور جرانيت', 'مقلاة تيفال عميقة', 'خلاط كهربائي متعدد', 'طقم سكاكين ستانلس'],
            'أجهزة' => ['مكيف سبليت موفر للطاقة', 'غسالة أوتوماتيك 10كجم', 'ثلاجة بابين إنفرتر', 'ميكروويف رقمي'],
            'ألعاب' => ['سيارة تحكم عن بُعد', 'مكعبات ليغو تعليمية', 'دمية أطفال تفاعلية', 'لعبة بازل 1000 قطعة'],
            'عطور' => ['عطر عود ملكي فاخر', 'مسك أبيض مركز', 'بخور كمبودي', 'عطر نسائي فرنسي'],
            'عناية' => ['كريم مرطب للبشرة', 'شامبو طبيعي بالزيوت', 'ماسك للشعر بالكيراتين', 'طقم مكياج احترافي'],
            'رياضة' => ['دمبل قابل للتعديل', 'سجادة يوغا مانعة للانزلاق', 'كرة قدم أصلية', 'حبل قفز سريع'],
            'أدوات' => ['طقم مفكات متعددة', 'مثقاب كهربائي', 'شريط قياس معدني', 'صندوق أدوات متكامل'],
        ];

        // ═══════════════════════════════════════════════════════════════
        // 2. جلب البيانات الأساسية
        // ═══════════════════════════════════════════════════════════════
        $categories = Category::all();
        $branch = Branch::where('status', 'active')->first() ?? Branch::first();
        $store = $branch ? Store::where('branch_id', $branch->id)->first() : Store::first();

        if ($categories->isEmpty() || !$branch || !$store) {
            $this->command->error('❌ تأكد من وجود تصنيفات، فرع، ومتجر في قاعدة البيانات أولاً.');
            return;
        }

        $this->command->info('📦 جاري إضافة 4 منتجات لكل تصنيف...');
        $totalAdded = 0;

        foreach ($categories as $category) {
            $this->command->comment("➡️ معالجة تصنيف: {$category->name}");

            for ($i = 1; $i <= 4; $i++) {
                $productName = $this->generateProductName($category->name, $productDictionary, $faker, $i);
                
                // التأكد من عدم تكرار اسم المنتج في نفس التصنيف
                while (Product::where('category_id', $category->id)->where('name', $productName)->exists()) {
                    $productName .= ' - ' . $faker->numberBetween(1, 100);
                }

                Product::create([
                    'branch_id'           => $branch->id,
                    'store_id'            => $store->id,
                    'category_id'         => $category->id,
                    'name'                => $productName,
                    'slug'                => Str::slug($productName) . '-' . Str::random(6),
                    'short_description'   => 'منتج مميز في قسم ' . $category->name,
                    'description'         => $faker->paragraphs(3, true),
                    'price'               => $faker->randomFloat(2, 50, 2500),
                    'compare_at_price'    => $faker->boolean(40) ? $faker->randomFloat(2, 2600, 3000) : null,
                    'sku'                 => strtoupper($category->id . '-' . Str::random(6)),
                    'status'              => 'active',
                    'is_featured'         => $faker->boolean(30),
                    'published_at'        => now(),
                    'weight'              => $faker->randomFloat(2, 0.1, 10),
                    'is_returnable'       => true,
                    'price_includes_tax'  => true,
                    'has_variants'        => false,
                ]);

                $totalAdded++;
            }
        }

        $this->command->info("✅ تمت إضافة {$totalAdded} منتج جديد بنجاح!");
    }

    /**
     * توليد اسم المنتج بناءً على التصنيف
     */
    private function generateProductName(string $categoryName, array $dictionary, $faker, int $index): string
    {
        // 1. البحث عن تطابق في القاموس
        foreach ($dictionary as $keyword => $products) {
            if (Str::contains($categoryName, $keyword)) {
                // استخدام الفهرس (1 إلى 4) لاختيار منتج مختلف في كل مرة
                return $products[($index - 1) % count($products)];
            }
        }

        // 2. إذا لم يوجد تطابق، نولد اسماً ديناميكياً ينتمي للتصنيف
        $adjectives = ['فاخر', 'أصلي', 'ممتاز', 'احترافي', 'عصري', 'كلاسيكي'];
        $adjective = $adjectives[array_rand($adjectives)];
        
        return $categoryName . ' ' . $adjective . ' - إصدار ' . $index . ' ' . $faker->numberBetween(1, 99);
    }
}