<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class RemainingProductsImagesSeeder extends Seeder
{
    public function run(): void
    {
        // ═══════════════════════════════════════════════════════════════
        // 1. تجهيز المجلدات
        // ═══════════════════════════════════════════════════════════════
        $mainDir = public_path('products_images');
        $subDir  = public_path('products_images/variants');

        // التأكد من وجود المجلدات (في حال لم يتم إنشاؤها سابقاً)
        if (!File::exists($mainDir)) {
            File::makeDirectory($mainDir, 0755, true);
        }
        if (!File::exists($subDir)) {
            File::makeDirectory($subDir, 0755, true);
        }

        // ═══════════════════════════════════════════════════════════════
        // 2. قاموس روابط الصور الحقيقية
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
        // 3. جلب المنتجات التي لا تمتلك صوراً فقط
        // ═══════════════════════════════════════════════════════════════
        $products = Product::doesntHave('images')->get();
        $totalCount = $products->count();

        $this->command->info("🖼️  جاري معالجة صور {$totalCount} منتج (الذين لا يمتلكون صوراً)...");

        $bar = $this->command->getOutput()->createProgressBar($totalCount);
        $bar->start();

        foreach ($products as $index => $product) {
            // ═══ تحديد عدد الصور الفرعية بناءً على ترتيب المنتج ═══
            if ($index < 300) {
                $subImagesCount = 1; // 300 منتج: 1 فرعية
            } elseif ($index < 400) {
                $subImagesCount = 2; // 100 منتج: 2 فرعية
            } else {
                $subImagesCount = 3; // 90 منتج: 3 فرعية
            }

            // اختيار مفاتيح عشوائية من مصفوفة الصور
            $randomKeys = array_rand($imagePool, $subImagesCount + 1);
            $selectedImages = [];
            foreach ($randomKeys as $key) {
                $selectedImages[] = $imagePool[$key];
            }

            // ═══════════════════════════════════════════════════════════════
            // أ. الصورة الرئيسية
            // ═══════════════════════════════════════════════════════════════
            $mainImageUrl = $selectedImages[0];
            $mainFilename = 'main_' . $product->id . '_' . Str::random(8) . '.jpg';
            $mainLocalPath = $mainDir . '/' . $mainFilename;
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
            // ب. الصور الفرعية
            // ═══════════════════════════════════════════════════════════════
            for ($i = 1; $i <= $subImagesCount; $i++) {
                $subImageUrl = $selectedImages[$i];
                $subFilename = 'sub_' . $product->id . '_' . $i . '_' . Str::random(8) . '.jpg';
                $subLocalPath = $subDir . '/' . $subFilename;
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
        $this->command->info('✅ تمت العملية بنجاح! تمت إضافة الصور للمنتجات المتبقية.');
    }
}