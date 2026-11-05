<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Store;
use App\Models\Banner;
use App\Models\User;
use App\Models\DeliveryAgent;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ComprehensiveImageSeeder extends Seeder
{
    public function run(): void
    {
        // ═══════════════════════════════════════════════════════════════
        // 1. تجهيز المجلدات وحذف الملفات القديمة
        // ═══════════════════════════════════════════════════════════════
        $paths = [
            'category_image'        => public_path('category_image'),
            'brand_image'           => public_path('brand_image'),
            'stores'                => public_path('stores'),
            'banners'               => public_path('uploads/banners'),
            'avatars'               => public_path('avatars'),
            'agents_images'         => public_path('agents_images'),
        ];

        foreach ($paths as $key => $path) {
            if (File::exists($path)) {
                File::cleanDirectory($path);
            } else {
                File::makeDirectory($path, 0755, true);
            }
        }
        $this->command->info("🗑️  تم تجهيز المجلدات وحذف الملفات القديمة.");

        // ═══════════════════════════════════════════════════════════════
        // 2. خريطة الصور للتصنيفات (حسب الكلمات المفتاحية)
        // ═══════════════════════════════════════════════════════════════
        $categoryImages = [
            'إلكترونيات'  => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=800&q=80',
            'جوال'        => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800&q=80',
            'لابتوب'      => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=800&q=80',
            'ملابس'       => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800&q=80',
            'أزياء'       => 'https://images.unsplash.com/photo-1445205170230-053b83016050?w=800&q=80',
            'أحذية'       => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80',
            'أغذية'       => 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=800&q=80',
            'مطبخ'        => 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=800&q=80',
            'ألعاب'       => 'https://images.unsplash.com/photo-1558060370-d644479cb6f7?w=800&q=80',
            'عطور'        => 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800&q=80',
            'عناية'       => 'https://images.unsplash.com/photo-1556228578-0d85b1a4d571?w=800&q=80',
            'رياضة'       => 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=800&q=80',
            'default'     => 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=800&q=80', // صورة متجر افتراضية
        ];

        // ═══════════════════════════════════════════════════════════════
        // 3. معالجة التصنيفات
        // ═══════════════════════════════════════════════════════════════
        $categories = Category::all();
        foreach ($categories as $cat) {
            $imgUrl = $categoryImages['default'];
            foreach ($categoryImages as $keyword => $url) {
                if ($keyword !== 'default' && Str::contains($cat->name, $keyword)) {
                    $imgUrl = $url;
                    break;
                }
            }
            $filename = 'cat_' . $cat->id . '_' . Str::random(6) . '.jpg';
            $this->downloadImage($imgUrl, $paths['category_image'] . '/' . $filename);
            $cat->update(['image_url' => '/category_image/' . $filename]);
        }
        $this->command->info("✅ تمت معالجة صور التصنيفات.");

        // ═══════════════════════════════════════════════════════════════
        // 4. معالجة الماركات (Brands)
        // ═══════════════════════════════════════════════════════════════
        $brandImages = [
            'https://images.unsplash.com/photo-1611162617474-5b21e879e113?w=400&h=400&fit=crop&q=80', // Nike-ish
            'https://images.unsplash.com/photo-1611162616305-c69b3fa7fbe0?w=400&h=400&fit=crop&q=80', // Apple-ish
            'https://images.unsplash.com/photo-1542496658-e33a6d0d50f6?w=400&h=400&fit=crop&q=80', // Adidas-ish
            'https://images.unsplash.com/photo-1563114773-84221bd62daa?w=400&h=400&fit=crop&q=80', // Samsung-ish
        ];
        $brands = Brand::all();
        foreach ($brands as $index => $brand) {
            $filename = 'brand_' . $brand->id . '_' . Str::random(6) . '.jpg';
            $imgUrl = $brandImages[$index % count($brandImages)];
            $this->downloadImage($imgUrl, $paths['brand_image'] . '/' . $filename);
            $brand->update([
                'logo_url' => '/brand_image/' . $filename,
                // 'banner_url' => '/brand_image/' . $filename, // يمكنك تفعيلها إذا كان حقل البانر موجوداً في جدولك
            ]);
        }
        $this->command->info("✅ تمت معالجة صور الماركات.");

        // ═══════════════════════════════════════════════════════════════
        // 5. معالجة المتاجر (Stores)
        // ═══════════════════════════════════════════════════════════════
        $storeImages = [
            'https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?w=800&q=80',
            'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&q=80',
            'https://images.unsplash.com/photo-1578916171728-46686eac8d58?w=800&q=80',
            'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?w=800&q=80',
        ];
        $stores = Store::all();
        foreach ($stores as $index => $store) {
            $filename = 'store_' . $store->id . '_' . Str::random(6) . '.jpg';
            $imgUrl = $storeImages[$index % count($storeImages)];
            $this->downloadImage($imgUrl, $paths['stores'] . '/' . $filename);
            $store->update([
                'logo_url' => '/stores/' . $filename,
                'cover_url' => '/stores/' . $filename, // استخدام نفس الصورة للغلاف
            ]);
        }
        $this->command->info("✅ تمت معالجة صور المتاجر.");

        // ═══════════════════════════════════════════════════════════════
        // 6. معالجة البنرات (Banners)
        // ═══════════════════════════════════════════════════════════════
        $bannerImages = [
            'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=1200&q=80', // Sale banner
            'https://images.unsplash.com/photo-1607083206968-13611e3d76db?w=1200&q=80', // Discount banner
            'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1200&q=80', // Shopping banner
        ];
        $banners = Banner::all();
        foreach ($banners as $index => $banner) {
            $filename = 'banner_' . $banner->id . '_' . Str::random(6) . '.jpg';
            $imgUrl = $bannerImages[$index % count($bannerImages)];
            $this->downloadImage($imgUrl, $paths['banners'] . '/' . $filename);
            $banner->update([
                'image_url_desktop' => '/uploads/banners/' . $filename,
                'image_url_mobile'  => '/uploads/banners/' . $filename, // للموبايل أيضاً
            ]);
        }
        $this->command->info("✅ تمت معالجة صور البنرات.");

        // ═══════════════════════════════════════════════════════════════
        // 7. معالجة المستخدمين (Users) - صور الأفاتار
        // ═══════════════════════════════════════════════════════════════
        $users = User::all();
        foreach ($users as $user) {
            // استخدام خدمة pravatar لتوليد صور أفاتار حقيقية وثابتة لكل مستخدم
            $imgUrl = 'https://i.pravatar.cc/300?u=' . $user->email;
            $filename = 'user_' . $user->id . '_' . Str::random(6) . '.jpg';
            
            $this->downloadImage($imgUrl, $paths['avatars'] . '/' . $filename);
            $user->update(['avatar_url' => '/avatars/' . $filename]);
        }
        $this->command->info("✅ تمت معالجة صور المستخدمين.");

        // ═══════════════════════════════════════════════════════════════
        // 8. معالجة مندوبي التوصيل (Delivery Agents)
        // ═══════════════════════════════════════════════════════════════
        $agentImages = [
            'https://images.unsplash.com/photo-1557003626-5a52a5eb0b2c?w=400&h=400&fit=crop&q=80',
            'https://images.unsplash.com/photo-1595152772835-219674b2a8a6?w=400&h=400&fit=crop&q=80',
            'https://images.unsplash.com/photo-1628157588553-5eeea00af15c?w=400&h=400&fit=crop&q=80',
            'https://images.unsplash.com/photo-1533294455009-a77b7557d2d1?w=400&h=400&fit=crop&q=80',
        ];
        $agents = DeliveryAgent::all();
        foreach ($agents as $index => $agent) {
            $filename = 'agent_' . $agent->id . '_' . Str::random(6) . '.jpg';
            $imgUrl = $agentImages[$index % count($agentImages)];
            $this->downloadImage($imgUrl, $paths['agents_images'] . '/' . $filename);
            $agent->update(['avatar_url' => '/agents_images/' . $filename]);
        }
        $this->command->info("✅ تمت معالجة صور المندوبين.");

        $this->command->info("🎉 اكتملت العملية بنجاح! تم تحديث جميع الصور.");
    }

    /**
     * دالة مساعدة لتنزيل الصور وحفظها
     */
    private function downloadImage(string $url, string $savePath): void
    {
        try {
            $content = @file_get_contents($url);
            if ($content !== false) {
                File::put($savePath, $content);
            } else {
                $this->command->warn("\n⚠️ فشل تنزيل الصورة: {$url}");
            }
        } catch (\Exception $e) {
            $this->command->warn("\n⚠️ خطأ أثناء التنزيل: " . $e->getMessage());
        }
    }
}