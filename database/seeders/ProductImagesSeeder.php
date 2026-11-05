<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProductImagesSeeder extends Seeder
{
    public function run(): void
    {
        // ═══════════════════════════════════════════════════════════════
        // 1. مسح جميع سجلات الصور من قاعدة البيانات
        // ═══════════════════════════════════════════════════════════════
        ProductImage::truncate(); 
        $this->command->info("🗑️  تم مسح جميع سجلات الصور من قاعدة البيانات.");

        // ═══════════════════════════════════════════════════════════════
        // 2. تجهيز المجلدات وحذف الملفات القديمة
        // ═══════════════════════════════════════════════════════════════
        $mainDir = public_path('products_images');
        $subDir  = public_path('products_images/variants');

        // حذف المجلد القديم إذا وجد (لضمان بيئة نظيفة)
        if (File::exists($mainDir)) {
            File::deleteDirectory($mainDir);
        }
        
        // إنشاء المجلدات من جديد
        File::makeDirectory($mainDir, 0755, true);
        File::makeDirectory($subDir, 0755, true);

        // حذف مجلدات أخرى قد تكون بقيت من إعدادات سابقة
        $oldVariantsDir = public_path('variants');
        if (File::exists($oldVariantsDir)) {
            File::deleteDirectory($oldVariantsDir);
        }
        $oldAgentDir = public_path('agent_images');
        if (File::exists($oldAgentDir)) {
            File::deleteDirectory($oldAgentDir);
        }

        $this->command->info("🗑️  تم حذف جميع الصور القديمة من السيرفر وإنشاء مجلدات جديدة.");

        // ═══════════════════════════════════════════════════════════════
        // 3. قاموس روابط الصور الحقيقية
        // ═══════════════════════════════════════════════════════════════
        $imagePool = [
            'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800&q=80',
            'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=800&q=80',
            'https://images.unsplash.com/photo-1580910051074-3eb694886505?w=800&q=80',
            'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=800&q=80',
            'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=800&q=80',
            'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800&q=80',
            'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=800&q=80',
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80',
            'https://images.unsplash.com/photo-1539008835657-9e8e9680c956?w=800&q=80',
            'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=800&q=80',
            'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=800&q=80',
            'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=800&q=80',
            'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?w=800&q=80',
            'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=800&q=80',
            'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800&q=80',
            'https://images.unsplash.com/photo-1574269909862-7e1d70bb8078?w=800&q=80',
            'https://images.unsplash.com/photo-1590794056226-79ef3a8147e1?w=800&q=80',
            'https://images.unsplash.com/photo-1558060370-d644479cb6f7?w=800&q=80',
            'https://images.unsplash.com/photo-1594787318286-3d835c1d207f?w=800&q=80',
            'https://images.unsplash.com/photo-1587654780291-39c9404d746b?w=800&q=80',
            'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800&q=80',
            'https://images.unsplash.com/photo-1594035910387-fea47794261f?w=800&q=80',
            'https://images.unsplash.com/photo-1556228578-0d85b1a4d571?w=800&q=80',
            'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=800&q=80',
            'https://images.unsplash.com/photo-1584735935682-2f2b69dff9d2?w=800&q=80',
            'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800&q=80',
        ];

        // ═══════════════════════════════════════════════════════════════
        // 4. اختيار 300 منتج عشوائياً
        // ═══════════════════════════════════════════════════════════════
        $totalProductsToProcess = 300;
        $products = Product::inRandomOrder()->take($totalProductsToProcess)->get();
        
        $actualCount = $products->count();
        $this->command->info("🖼️  جاري معالجة صور {$actualCount} منتج (تم اختيارها عشوائياً)...");

        $bar = $this->command->getOutput()->createProgressBar($actualCount);
        $bar->start();

        foreach ($products as $index => $product) {
            // تحديد عدد الصور الفرعية
            if ($index < 200) {
                $subImagesCount = 1; // 200 منتج: 1 فرعية
            } elseif ($index < 250) {
                $subImagesCount = 2; // 50 منتج: 2 فرعية
            } else {
                $subImagesCount = 3; // 50 منتج: 3 فرعية
            }

            // اختيار مفاتيح عشوائية من مصفوفة الصور
            $randomKeys = array_rand($imagePool, $subImagesCount + 1);
            $selectedImages = [];
            foreach ($randomKeys as $key) {
                $selectedImages[] = $imagePool[$key];
            }

            // ═══════════════════════════════════════════════════════════════
            // أ. الصورة الرئيسية (في مجلد products_images)
            // ═══════════════════════════════════════════════════════════════
            $mainImageUrl = $selectedImages[0];
            $mainFilename = 'main_' . $product->id . '_' . Str::random(8) . '.jpg';
            $mainLocalPath = $mainDir . '/' . $mainFilename;
            
            // ✅ إضافة الشرطة المائلة في بداية المسار
            $mainDbPath = '/products_images/' . $mainFilename;

            try {
                $imageContent = @file_get_contents($mainImageUrl);
                if ($imageContent !== false) {
                    File::put($mainLocalPath, $imageContent);
                    
                    ProductImage::create([
                        'product_id'   => $product->id,
                        'original_url' => $mainDbPath,
                        'thumbnail_url'=> $mainDbPath,
                        'medium_url'   => $mainDbPath,
                        'large_url'    => $mainDbPath,
                        'is_primary'   => true,
                        'position'     => 0,
                    ]);
                }
            } catch (\Exception $e) {
                $this->command->warn("\n⚠️ فشل تنزيل الصورة الرئيسية للمنتج {$product->id}");
            }

            // ═══════════════════════════════════════════════════════════════
            // ب. الصور الفرعية (في مجلد products_images/variants)
            // ═══════════════════════════════════════════════════════════════
            for ($i = 1; $i <= $subImagesCount; $i++) {
                $subImageUrl = $selectedImages[$i];
                $subFilename = 'sub_' . $product->id . '_' . $i . '_' . Str::random(8) . '.jpg';
                $subLocalPath = $subDir . '/' . $subFilename;
                
                // ✅ إضافة الشرطة المائلة في بداية المسار
                $subDbPath = '/products_images/variants/' . $subFilename;

                try {
                    $imageContent = @file_get_contents($subImageUrl);
                    if ($imageContent !== false) {
                        File::put($subLocalPath, $imageContent);

                        ProductImage::create([
                            'product_id'   => $product->id,
                            'original_url' => $subDbPath,
                            'thumbnail_url'=> $subDbPath,
                            'medium_url'   => $subDbPath,
                            'large_url'    => $subDbPath,
                            'is_primary'   => false,
                            'position'     => $i,
                        ]);
                    }
                } catch (\Exception $e) {
                    $this->command->warn("\n⚠️ فشل تنزيل الصورة الفرعية {$i} للمنتج {$product->id}");
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('✅ تمت العملية بنجاح! تم مسح القديم وتنزيل الصور الجديدة لـ 300 منتج.');
    }
}