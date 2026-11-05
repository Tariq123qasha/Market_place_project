<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Branch;
use App\Models\Store;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class SmartFixProductsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('ar_SA');

        // ═══════════════════════════════════════════════════════════════
        // 1. خريطة الكلمات المفتاحية (⚠️ يجب تعديل هذا الجزء ليتطابق مع تصنيفاتك)
        // المفتاح = اسم التصنيف في قاعدة البيانات، القيمة = الكلمات التي تدل عليه
        // ═══════════════════════════════════════════════════════════════
        $categoryKeywords = [
            'إلكترونيات' => ['جوال', 'ايفون', 'سامسونج', 'لابتوب', 'كمبيوتر', 'شاحن', 'سماعة', 'تلفزيون', 'شاشة'],
            'أزياء'      => ['قميص', 'بنطال', 'حذاء', 'فستان', 'تيشيرت', 'جاكيت', 'ملابس', 'عباية'],
            'أغذية'      => ['أرز', 'زيت', 'سكر', 'شاي', 'قهوة', 'مكرونة', 'تمر', 'حليب', 'عصير'],
            'منزل'       => ['كرسي', 'طاولة', 'سرير', 'وسادة', 'سجادة', 'مطبخ', 'طبق', 'لمبة'],
            'ألعاب'      => ['لعبة', 'سيارة', 'دمية', 'مكعبات', 'بازل'],
        ];

        $categories = Category::all();

        if ($categories->isEmpty()) {
            $this->command->error('❌ لا يوجد تصنيفات في قاعدة البيانات. يرجى إضافة تصنيفات أولاً.');
            return;
        }

        // ═══════════════════════════════════════════════════════════════
        // 2. تصحيح تصنيفات المنتجات الحالية
        // ═══════════════════════════════════════════════════════════════
        $this->command->info('🔍 جاري فحص وتصحيح تصنيفات المنتجات الحالية...');
        
        $products = Product::all();
        $fixedCount = 0;

        foreach ($products as $product) {
            $matchedCategoryName = null;

            // البحث عن الكلمة المفتاحية داخل اسم المنتج
            foreach ($categoryKeywords as $catName => $keywords) {
                foreach ($keywords as $keyword) {
                    if (Str::contains($product->name, $keyword)) {
                        $matchedCategoryName = $catName;
                        break 2; // الخروج من الحلقتين بمجرد إيجاد تطابق
                    }
                }
            }

            // إذا وجدنا تصنيفاً يناسب المنتج، نتحقق من تصنيفه الحالي
            if ($matchedCategoryName) {
                $targetCategory = Category::where('name', 'LIKE', "%{$matchedCategoryName}%")->first();

                if ($targetCategory && $product->category_id !== $targetCategory->id) {
                    $product->update(['category_id' => $targetCategory->id]);
                    $fixedCount++;
                }
            }
        }

        $this->command->info("✅ تم تصحيح تصنيف {$fixedCount} منتج.");

        // ═══════════════════════════════════════════════════════════════
        // 3. إضافة منتجات للتصنيفات التي تحتوي على أقل من منتجين
        // ═══════════════════════════════════════════════════════════════
        $this->command->info('📦 جاري إضافة منتجات للتصنيفات الفارغة...');

        // جلب فرع ومتجر لربط المنتجات الجديدة بهما
        $branch = Branch::where('status', 'active')->first() ?? Branch::first();
        $store = $branch ? Store::where('branch_id', $branch->id)->first() : Store::first();

        if (!$branch || !$store) {
            $this->command->error('❌ لا يوجد فروع أو متاجر لربط المنتجات بها. يرجى تشغيل Seeders الفروع أولاً.');
            return;
        }

        $addedCount = 0;

        foreach ($categories as $category) {
            // عد المنتجات في هذا التصنيف
            $productCount = Product::where('category_id', $category->id)->count();

            // إذا كان أقل من 2، نضيف العدد المطلوب
            $needed = 2 - $productCount;

            for ($i = 0; $i < $needed; $i++) {
                $productName = $category->name . ' - ' . $faker->word . ' ' . $faker->numberBetween(1, 100);
                
                Product::create([
                    'branch_id' => $branch->id,
                    'store_id' => $store->id,
                    'category_id' => $category->id,
                    'name' => $productName,
                    'slug' => Str::slug($productName) . '-' . Str::random(5),
                    'short_description' => $faker->sentence(10),
                    'description' => $faker->paragraph(3),
                    'price' => $faker->randomFloat(2, 10, 1000), // سعر عشوائي بين 10 و 1000
                    'sku' => strtoupper(Str::random(8)), // رقم تسلسلي عشوائي
                    'status' => 'active',
                    'is_featured' => $faker->boolean(20), // 20% فرصة أن يكون مميزاً
                    'published_at' => now(),
                    'weight' => $faker->randomFloat(2, 0.1, 5),
                ]);
                $addedCount++;
            }
        }

        $this->command->info("✅ تمت إضافة {$addedCount} منتج جديد للتصنيفات الفارغة.");
        $this->command->info('🎉 اكتملت العملية بنجاح!');
    }
}