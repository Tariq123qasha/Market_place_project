<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * 20 منتج/فرع × 7 فروع = 140 منتج
     */
    public function run(): void
    {
        $branches = Branch::with(['store', 'primaryWarehouse'])->get();

        if ($branches->isEmpty()) {
            $this->command->error('❌ No branches. Run DemoDataSeeder first.');
            return;
        }

        if (Category::count() === 0 || Brand::count() === 0) {
            $this->command->error('❌ Missing categories or brands.');
            return;
        }

        foreach ($branches as $branch) {
            $templates = $this->getTemplatesForBranch($branch);

            if (empty($templates)) {
                $this->command->warn("  ⚠️ Branch #{$branch->id}: no templates");
                continue;
            }

            $created = 0;
            $skipped = 0;

            foreach ($templates as $idx => $template) {
                try {
                    if ($this->createProduct($branch, $template, $idx + 1)) {
                        $created++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    $this->command->error("    ❌ Product #{$idx} ({$template['name']}): {$e->getMessage()}");
                }
            }

            $this->command->info("  ✓ Branch #{$branch->id} ({$branch->store?->name}): {$created} created, {$skipped} skipped");
        }

        $this->reportSummary();
    }

    // ══════════════════════════════════════════════════════════════
    // Dispatcher
    // ══════════════════════════════════════════════════════════════
    private function getTemplatesForBranch(Branch $branch): array
    {
        $storeSlug = $branch->store?->slug ?? '';

        return match (true) {
            str_contains($storeSlug, 'electronic') => $this->electronicsTemplates(),
            str_contains($storeSlug, 'fashion')    => $this->fashionTemplates(),
            str_contains($storeSlug, 'home')       => $this->homeTemplates(),
            str_contains($storeSlug, 'sport')      => $this->sportsTemplates(),
            str_contains($storeSlug, 'toys')       => $this->toysTemplates(),
            str_contains($storeSlug, 'beauty')     => $this->beautyTemplates(),
            default                                 => $this->generalTemplates(),
        };
    }

    // ══════════════════════════════════════════════════════════════
    // Electronics (20)
    // ══════════════════════════════════════════════════════════════
    private function electronicsTemplates(): array
    {
        return [
            ['name' => 'آيفون 15 برو ماكس - 256GB', 'cat' => 'iphone-15', 'brand' => 'Apple', 'price' => 5699, 'weight' => 0.22, 'desc' => 'آيفون 15 برو ماكس بشاشة 6.7 بوصة، معالج A17 Pro، كاميرا 48 ميجابكسل، هيكل تيتانيوم.'],
            ['name' => 'آيفون 15 - 128GB', 'cat' => 'iphone-15', 'brand' => 'Apple', 'price' => 3499, 'weight' => 0.17, 'desc' => 'آيفون 15 بشاشة 6.1 بوصة، معالج A16 Bionic، كاميرا 48 ميجابكسل.'],
            ['name' => 'آيفون 14 - 128GB', 'cat' => 'iphone-14', 'brand' => 'Apple', 'price' => 2999, 'weight' => 0.17, 'desc' => 'آيفون 14 بشاشة 6.1 بوصة، معالج A15 Bionic، كاميرا 12 ميجابكسل.'],
            ['name' => 'سامسونج جالاكسي S24 ألترا - 512GB', 'cat' => 'galaxy-s', 'brand' => 'Samsung', 'price' => 4999, 'weight' => 0.23, 'desc' => 'جالاكسي S24 ألترا بشاشة 6.8 بوصة Dynamic AMOLED، كاميرا 200 ميجابكسل، قلم S Pen.'],
            ['name' => 'سامسونج جالاكسي S24 - 256GB', 'cat' => 'galaxy-s', 'brand' => 'Samsung', 'price' => 3299, 'weight' => 0.17, 'desc' => 'جالاكسي S24 بشاشة 6.2 بوصة، معالج Exynos 2400.'],
            ['name' => 'ماك بوك برو 16 إنش M3 Max', 'cat' => 'macbook', 'brand' => 'Apple', 'price' => 11999, 'weight' => 2.14, 'desc' => 'ماك بوك برو 16 إنش بشريحة M3 Max، شاشة Liquid Retina XDR.'],
            ['name' => 'ماك بوك Air 13 إنش M2', 'cat' => 'macbook', 'brand' => 'Apple', 'price' => 4799, 'weight' => 1.24, 'desc' => 'ماك بوك Air بشريحة M2، ذاكرة 8GB.'],
            ['name' => 'ديل XPS 15 - i7', 'cat' => 'laptops-windows', 'brand' => 'Dell', 'price' => 7999, 'weight' => 1.86, 'desc' => 'ديل XPS 15 بمعالج i7-13700H، ذاكرة 32GB.'],
            ['name' => 'لينوفو ThinkPad X1 Carbon', 'cat' => 'laptops-windows', 'brand' => 'Lenovo', 'price' => 6999, 'weight' => 1.12, 'desc' => 'ThinkPad X1 Carbon، ذاكرة 16GB، خفيف الوزن.'],
            ['name' => 'آبل AirPods Pro 2', 'cat' => 'earbuds', 'brand' => 'Apple', 'price' => 1099, 'weight' => 0.05, 'desc' => 'AirPods Pro 2 بإلغاء ضوضاء نشط، شريحة H2.'],
            ['name' => 'سامسونج Galaxy Buds 2 Pro', 'cat' => 'earbuds', 'brand' => 'Samsung', 'price' => 799, 'weight' => 0.05, 'desc' => 'Galaxy Buds 2 Pro بصوت Hi-Fi 24bit.'],
            ['name' => 'سوني WH-1000XM5', 'cat' => 'headphones', 'brand' => 'Sony', 'price' => 1499, 'weight' => 0.25, 'desc' => 'سماعات سوني فوق الأذن، أفضل إلغاء ضوضاء.'],
            ['name' => 'بوز QuietComfort Ultra', 'cat' => 'headphones', 'brand' => 'Bose', 'price' => 1799, 'weight' => 0.25, 'desc' => 'سماعات بوز QuietComfort Ultra، صوت مكاني غامر.'],
            ['name' => 'شاشة ديل 27 إنش 4K', 'cat' => 'screens-4k', 'brand' => 'Dell', 'price' => 2499, 'weight' => 5.8, 'desc' => 'شاشة UltraSharp 27 إنش 4K، USB-C.'],
            ['name' => 'سامسونج Odyssey G7 32 إنش', 'cat' => 'screens-gaming', 'brand' => 'Samsung', 'price' => 2899, 'weight' => 7.0, 'desc' => 'شاشة قيمنق 32 إنش QHD، 240Hz.'],
            ['name' => 'إل جي OLED evo C3 65 إنش', 'cat' => 'screens', 'brand' => 'LG', 'price' => 6999, 'weight' => 23.5, 'desc' => 'شاشة LG OLED evo C3، Dolby Vision.'],
            ['name' => 'شاحن سريع 65W USB-C', 'cat' => 'accessories', 'brand' => 'Samsung', 'price' => 149, 'weight' => 0.2, 'desc' => 'شاحن سريع 65W بمنفذ USB-C مزدوج.'],
            ['name' => 'ماوس لاسلكي احترافي', 'cat' => 'accessories', 'brand' => 'HP', 'price' => 89, 'weight' => 0.1, 'desc' => 'ماوس لاسلكي 1600 DPI.'],
            ['name' => 'سماعة JBL Tune 770NC', 'cat' => 'headphones', 'brand' => 'JBL', 'price' => 499, 'weight' => 0.22, 'desc' => 'سماعات JBL بإلغاء ضوضاء، بطارية 44 ساعة.'],
            ['name' => 'ساعة هواوي Watch GT 4', 'cat' => 'accessories', 'brand' => 'Huawei', 'price' => 999, 'weight' => 0.05, 'desc' => 'ساعة هواوي Watch GT 4، بطارية 14 يوم.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Fashion (20)
    // ══════════════════════════════════════════════════════════════
    private function fashionTemplates(): array
    {
        return [
            ['name' => 'قميص قطني كلاسيكي رجالي', 'cat' => 'shirts', 'brand' => 'Zara', 'price' => 149, 'weight' => 0.3, 'desc' => 'قميص رجالي 100% قطن، قصة مريحة.'],
            ['name' => 'تي شيرت قطن بياقة دائرية', 'cat' => 't-shirts', 'brand' => 'H&M', 'price' => 79, 'weight' => 0.2, 'desc' => 'تي شيرت قطني، متوفر بعدة ألوان.'],
            ['name' => 'بنطال جينز مستقيم', 'cat' => 'pants', 'brand' => 'Levi\'s', 'price' => 299, 'weight' => 0.5, 'desc' => 'بنطال جينز رجالي، قطن 98%.'],
            ['name' => 'جاكيت جلد طبيعي', 'cat' => 'jackets', 'brand' => 'Gucci', 'price' => 2499, 'weight' => 1.2, 'desc' => 'جاكيت جلد طبيعي فاخر.'],
            ['name' => 'حذاء كلاركس رسمي', 'cat' => 'men-shoes', 'brand' => 'Clarks', 'price' => 799, 'weight' => 0.9, 'desc' => 'حذاء كلاركس جلد طبيعي.'],
            ['name' => 'حذاء نايكي Air Zoom', 'cat' => 'men-shoes', 'brand' => 'Nike', 'price' => 699, 'weight' => 0.8, 'desc' => 'حذاء نايكي للجري.'],
            ['name' => 'فستان صيفي أنيق', 'cat' => 'dresses', 'brand' => 'Zara', 'price' => 249, 'weight' => 0.4, 'desc' => 'فستان نسائي صيفي، قطن ناعم.'],
            ['name' => 'فستان سهرة فاخر', 'cat' => 'dresses', 'brand' => 'Gucci', 'price' => 3999, 'weight' => 0.6, 'desc' => 'فستان سهرة فاخر بحرير.'],
            ['name' => 'بلوزة حرير فاخرة', 'cat' => 'blouses', 'brand' => 'Prada', 'price' => 1299, 'weight' => 0.2, 'desc' => 'بلوزة حرير نسائية أنيقة.'],
            ['name' => 'عباية كاجوال سوداء', 'cat' => 'abayas', 'brand' => 'H&M', 'price' => 349, 'weight' => 0.5, 'desc' => 'عباية كاجوال مريحة.'],
            ['name' => 'عباية خليجية مطرزة', 'cat' => 'abayas', 'brand' => 'H&M', 'price' => 799, 'weight' => 0.7, 'desc' => 'عباية خليجية بتطريز يدوي.'],
            ['name' => 'حقيبة يد جلد فاخرة', 'cat' => 'bags', 'brand' => 'Gucci', 'price' => 7999, 'weight' => 0.9, 'desc' => 'حقيبة يد جلد طبيعي، سلسلة ذهبية.'],
            ['name' => 'حقيبة كتف كاجوال', 'cat' => 'bags', 'brand' => 'Zara', 'price' => 299, 'weight' => 0.5, 'desc' => 'حقيبة كتف عملية متعددة الجيوب.'],
            ['name' => 'حذاء نسائي كعب عالي', 'cat' => 'women-shoes', 'brand' => 'Prada', 'price' => 1999, 'weight' => 0.6, 'desc' => 'حذاء نسائي كعب 8 سم.'],
            ['name' => 'حذاء رياضي نسائي', 'cat' => 'women-shoes', 'brand' => 'Adidas', 'price' => 449, 'weight' => 0.5, 'desc' => 'حذاء رياضي نسائي مريح.'],
            ['name' => 'قميص أولادي كاجوال', 'cat' => 'kids-boys', 'brand' => 'H&M', 'price' => 89, 'weight' => 0.2, 'desc' => 'قميص قطني أولادي.'],
            ['name' => 'فستان بناتي مشجر', 'cat' => 'kids-girls', 'brand' => 'Zara', 'price' => 149, 'weight' => 0.3, 'desc' => 'فستان بناتي مبهج.'],
            ['name' => 'حذاء أطفال رياضي', 'cat' => 'kids-shoes', 'brand' => 'Adidas', 'price' => 199, 'weight' => 0.4, 'desc' => 'حذاء أطفال رياضي سهل اللبس.'],
            ['name' => 'ساعة يد رجالية فاخرة', 'cat' => 'watches', 'brand' => 'Gucci', 'price' => 5499, 'weight' => 0.2, 'desc' => 'ساعة يد رجالية، سوار جلد.'],
            ['name' => 'نظارة شمسية رياضية', 'cat' => 'fashion-accessories', 'brand' => 'Nike', 'price' => 349, 'weight' => 0.05, 'desc' => 'نظارة شمسية UV400.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Home (20)
    // ══════════════════════════════════════════════════════════════
    private function homeTemplates(): array
    {
        return [
            ['name' => 'غسالة سامسونج أوتوماتيك 9 كجم', 'cat' => 'washing-machines', 'brand' => 'Samsung', 'price' => 2199, 'weight' => 65, 'desc' => 'غسالة 9 كجم، EcoBubble.'],
            ['name' => 'غسالة إل جي 10.5 كجم', 'cat' => 'washing-machines', 'brand' => 'LG', 'price' => 2499, 'weight' => 70, 'desc' => 'غسالة 10.5 كجم، AI Direct Drive.'],
            ['name' => 'غسالة ويرلبول 8 كجم', 'cat' => 'washing-machines', 'brand' => 'Whirlpool', 'price' => 1899, 'weight' => 60, 'desc' => 'غسالة 8 كجم، كفاءة A+++.'],
            ['name' => 'ثلاجة سامسونج 600 لتر', 'cat' => 'fridges', 'brand' => 'Samsung', 'price' => 4999, 'weight' => 95, 'desc' => 'ثلاجة 600 لتر، Twin Cooling.'],
            ['name' => 'ثلاجة إل جي 500 لتر', 'cat' => 'fridges', 'brand' => 'LG', 'price' => 4299, 'weight' => 88, 'desc' => 'ثلاجة 500 لتر، Linear Inverter.'],
            ['name' => 'مكيف سبليت 24000 BTU', 'cat' => 'air-conditioners', 'brand' => 'LG', 'price' => 3499, 'weight' => 40, 'desc' => 'مكيف سبليت، تبريد سريع.'],
            ['name' => 'مكنسة كهربائية 2000W', 'cat' => 'vacuum-cleaners', 'brand' => 'Philips', 'price' => 699, 'weight' => 5, 'desc' => 'مكنسة 2000W، فلتر HEPA.'],
            ['name' => 'كنبة زاوية 7 مقاعد', 'cat' => 'sofas', 'brand' => 'Bosch', 'price' => 4999, 'weight' => 120, 'desc' => 'كنبة زاوية فاخرة، قماش مقاوم.'],
            ['name' => 'طاولة طعام خشبية 8 كراسي', 'cat' => 'tables', 'brand' => 'Bosch', 'price' => 3999, 'weight' => 80, 'desc' => 'طاولة طعام خشب طبيعي.'],
            ['name' => 'سرير كينج فاخر', 'cat' => 'beds', 'brand' => 'Bosch', 'price' => 3499, 'weight' => 60, 'desc' => 'سرير كينج خشبي، مرتبة طبية.'],
            ['name' => 'خزانة ملابس 4 أبواب', 'cat' => 'wardrobes', 'brand' => 'Bosch', 'price' => 2499, 'weight' => 90, 'desc' => 'خزانة ملابس، 4 أبواب.'],
            ['name' => 'طقم أواني جرانيت 10 قطع', 'cat' => 'cookware', 'brand' => 'Tefal', 'price' => 449, 'weight' => 3, 'desc' => 'طقم أواني جرانيت غير لاصق.'],
            ['name' => 'طقم أطباق بورسلين 24 قطعة', 'cat' => 'plates', 'brand' => 'Tefal', 'price' => 349, 'weight' => 5, 'desc' => 'طقم أطباق بورسلين فاخر.'],
            ['name' => 'خلاط كهربائي 1000W', 'cat' => 'small-kitchen', 'brand' => 'Philips', 'price' => 349, 'weight' => 3, 'desc' => 'خلاط 1000W، ستانلس ستيل.'],
            ['name' => 'ماكينة قهوة إسبريسو', 'cat' => 'small-kitchen', 'brand' => 'Philips', 'price' => 1299, 'weight' => 5, 'desc' => 'ماكينة قهوة إسبريسو 15 بار.'],
            ['name' => 'طقم مناشف قطنية 6 قطع', 'cat' => 'bathroom', 'brand' => 'Tefal', 'price' => 199, 'weight' => 1, 'desc' => 'طقم مناشف قطن 100%.'],
            ['name' => 'سجاد صالة 3x4 متر', 'cat' => 'home-decor', 'brand' => 'Bosch', 'price' => 899, 'weight' => 10, 'desc' => 'سجاد صالة فاخر.'],
            ['name' => 'ثريا LED حديثة', 'cat' => 'home-decor', 'brand' => 'Philips', 'price' => 599, 'weight' => 4, 'desc' => 'ثريا LED عصرية.'],
            ['name' => 'مكواة بخار احترافية', 'cat' => 'small-kitchen', 'brand' => 'Philips', 'price' => 299, 'weight' => 2, 'desc' => 'مكواة بخار، تسخين سريع.'],
            ['name' => 'طقم توابل خشبي 12 قطعة', 'cat' => 'cookware', 'brand' => 'Tefal', 'price' => 149, 'weight' => 0.5, 'desc' => 'طقم توابل خشبي.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Sports (20)
    // ══════════════════════════════════════════════════════════════
    private function sportsTemplates(): array
    {
        return [
            ['name' => 'حذاء نايكي Air Zoom Pegasus 40', 'cat' => 'running-shoes', 'brand' => 'Nike', 'price' => 699, 'weight' => 0.8, 'desc' => 'حذاء جري، نعل Zoom Air.'],
            ['name' => 'حذاء أديداس Ultraboost', 'cat' => 'running-shoes', 'brand' => 'Adidas', 'price' => 899, 'weight' => 0.7, 'desc' => 'حذاء جري بتقنية Boost.'],
            ['name' => 'حذاء كرة قدم نايكي', 'cat' => 'football-shoes', 'brand' => 'Nike', 'price' => 799, 'weight' => 0.5, 'desc' => 'حذاء كرة قدم احترافي.'],
            ['name' => 'حذاء كرة سلة أديداس', 'cat' => 'basketball-shoes', 'brand' => 'Adidas', 'price' => 749, 'weight' => 0.6, 'desc' => 'حذاء كرة سلة بدعم كاحل.'],
            ['name' => 'تي شيرت رياضي رجالي', 'cat' => 'sports-men', 'brand' => 'Nike', 'price' => 129, 'weight' => 0.2, 'desc' => 'تي شيرت رياضي سريع الجفاف.'],
            ['name' => 'شورت رياضي رجالي', 'cat' => 'sports-men', 'brand' => 'Adidas', 'price' => 99, 'weight' => 0.15, 'desc' => 'شورت رياضي، جيوب جانبية.'],
            ['name' => 'ليقنز نسائي رياضي', 'cat' => 'sports-women', 'brand' => 'Adidas', 'price' => 199, 'weight' => 0.3, 'desc' => 'ليقنز ضاغط مرن.'],
            ['name' => 'حمالة صدر رياضية', 'cat' => 'sports-women', 'brand' => 'Nike', 'price' => 149, 'weight' => 0.15, 'desc' => 'حمالة رياضية داعمة.'],
            ['name' => 'دمبل قابل للتعديل 20 كجم', 'cat' => 'weights', 'brand' => 'Puma', 'price' => 599, 'weight' => 20, 'desc' => 'دمبل 2-20 كجم.'],
            ['name' => 'طقم أثقال 50 كجم', 'cat' => 'weights', 'brand' => 'Puma', 'price' => 899, 'weight' => 50, 'desc' => 'طقم أثقال حديد 50 كجم.'],
            ['name' => 'سجادة يوغا 6mm', 'cat' => 'yoga', 'brand' => 'Adidas', 'price' => 129, 'weight' => 1, 'desc' => 'سجادة يوغا مضادة للانزلاق.'],
            ['name' => 'كتلة يوغا إسفنجية', 'cat' => 'yoga', 'brand' => 'Adidas', 'price' => 79, 'weight' => 0.3, 'desc' => 'كتلة يوغا إسفنجية.'],
            ['name' => 'جهاز مشي كهربائي', 'cat' => 'home-gym', 'brand' => 'Puma', 'price' => 2499, 'weight' => 60, 'desc' => 'جهاز مشي منزلي، شاشة LCD.'],
            ['name' => 'دراجة ثابتة منزلية', 'cat' => 'home-gym', 'brand' => 'Puma', 'price' => 1899, 'weight' => 40, 'desc' => 'دراجة ثابتة، 8 مستويات.'],
            ['name' => 'كرة قدم FIFA حجم 5', 'cat' => 'outdoor-sports', 'brand' => 'Adidas', 'price' => 199, 'weight' => 0.45, 'desc' => 'كرة قدم معتمدة FIFA.'],
            ['name' => 'كرة سلة احترافية', 'cat' => 'outdoor-sports', 'brand' => 'Nike', 'price' => 249, 'weight' => 0.6, 'desc' => 'كرة سلة، حجم 7.'],
            ['name' => 'حبل قفز سريع', 'cat' => 'outdoor-sports', 'brand' => 'Nike', 'price' => 49, 'weight' => 0.1, 'desc' => 'حبل قفز قابل للتعديل.'],
            ['name' => 'زجاجة ماء رياضية 1L', 'cat' => 'outdoor-sports', 'brand' => 'Nike', 'price' => 59, 'weight' => 0.3, 'desc' => 'زجاجة BPA-free.'],
            ['name' => 'حقيبة رياضية كبيرة', 'cat' => 'outdoor-sports', 'brand' => 'Adidas', 'price' => 179, 'weight' => 0.8, 'desc' => 'حقيبة رياضية متعددة الجيوب.'],
            ['name' => 'قفازات رفع أثقال', 'cat' => 'weights', 'brand' => 'Puma', 'price' => 89, 'weight' => 0.2, 'desc' => 'قفازات رفع أثقال.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Toys (20)
    // ══════════════════════════════════════════════════════════════
    private function toysTemplates(): array
    {
        return [
            ['name' => 'ليغو كلاسيك 1500 قطعة', 'cat' => 'building-blocks', 'brand' => 'LEGO', 'price' => 199, 'weight' => 1.5, 'desc' => 'علبة ليغو 1500 قطعة.'],
            ['name' => 'ليغو Friends 500 قطعة', 'cat' => 'building-blocks', 'brand' => 'LEGO', 'price' => 149, 'weight' => 0.8, 'desc' => 'ليغو Friends للبنات.'],
            ['name' => 'ليغو Technic 800 قطعة', 'cat' => 'building-blocks', 'brand' => 'LEGO', 'price' => 349, 'weight' => 2, 'desc' => 'ليغو Technic للمتقدمين.'],
            ['name' => 'مكعبات مغناطيسية 100 قطعة', 'cat' => 'educational-toys', 'brand' => 'LEGO', 'price' => 249, 'weight' => 1.2, 'desc' => 'مكعبات مغناطيسية تعليمية.'],
            ['name' => 'لعبة باربي مصممة أزياء', 'cat' => 'dolls', 'brand' => 'Hasbro', 'price' => 149, 'weight' => 0.3, 'desc' => 'دمية باربي.'],
            ['name' => 'لعبة دب كبير 60 سم', 'cat' => 'dolls', 'brand' => 'Hasbro', 'price' => 199, 'weight' => 1, 'desc' => 'دب محشو ناعم.'],
            ['name' => 'مونوبولي كلاسيك', 'cat' => 'board-games', 'brand' => 'Hasbro', 'price' => 129, 'weight' => 0.8, 'desc' => 'لعبة مونوبولي.'],
            ['name' => 'لعبة Scrabble عربية', 'cat' => 'board-games', 'brand' => 'Hasbro', 'price' => 99, 'weight' => 0.6, 'desc' => 'لعبة Scrabble تعليمية.'],
            ['name' => 'شطرنج خشبي فاخر', 'cat' => 'board-games', 'brand' => 'Hasbro', 'price' => 249, 'weight' => 1, 'desc' => 'شطرنج خشب فاخر.'],
            ['name' => 'سيارة تحكم عن بعد', 'cat' => 'rc-toys', 'brand' => 'Hasbro', 'price' => 249, 'weight' => 1, 'desc' => 'سيارة تحكم سرعة عالية.'],
            ['name' => 'طائرة درون صغيرة', 'cat' => 'rc-toys', 'brand' => 'Hasbro', 'price' => 399, 'weight' => 0.5, 'desc' => 'درون صغيرة بكاميرا.'],
            ['name' => 'قطار كهربائي', 'cat' => 'rc-toys', 'brand' => 'LEGO', 'price' => 599, 'weight' => 2, 'desc' => 'قطار كهربائي بمسار.'],
            ['name' => 'نينتندو سويتش + ماريو كارت', 'cat' => 'nintendo', 'brand' => 'Sony', 'price' => 1199, 'weight' => 0.5, 'desc' => 'نينتندو سويتش.'],
            ['name' => 'لعبة بلايستيشن 5', 'cat' => 'playstation', 'brand' => 'Sony', 'price' => 2499, 'weight' => 4.5, 'desc' => 'جهاز PS5 مع يد.'],
            ['name' => 'لعبة إكس بوكس Series X', 'cat' => 'xbox', 'brand' => 'Sony', 'price' => 2299, 'weight' => 4.5, 'desc' => 'Xbox Series X.'],
            ['name' => 'يد تحكم بلايستيشن إضافية', 'cat' => 'playstation', 'brand' => 'Sony', 'price' => 299, 'weight' => 0.3, 'desc' => 'يد DualSense إضافية.'],
            ['name' => 'لعبة FIFA 24 PS5', 'cat' => 'playstation', 'brand' => 'Sony', 'price' => 249, 'weight' => 0.2, 'desc' => 'FIFA 24 نسخة PS5.'],
            ['name' => 'لعبة نطاطة 3 أحجام', 'cat' => 'outdoor-toys', 'brand' => 'Hasbro', 'price' => 89, 'weight' => 0.5, 'desc' => 'لعبة نطاطة.'],
            ['name' => 'طائرة ورقية كبيرة', 'cat' => 'outdoor-toys', 'brand' => 'Hasbro', 'price' => 79, 'weight' => 0.3, 'desc' => 'طائرة ورقية.'],
            ['name' => 'رمل حركي 2 كجم', 'cat' => 'educational-toys', 'brand' => 'Hasbro', 'price' => 59, 'weight' => 2, 'desc' => 'رمل حركي.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Beauty (20)
    // ══════════════════════════════════════════════════════════════
    private function beautyTemplates(): array
    {
        return [
            ['name' => 'ديور سوفاج عطر رجالي 100ml', 'cat' => 'men-perfumes', 'brand' => 'Dior', 'price' => 599, 'weight' => 0.3, 'desc' => 'عطر ديور سوفاج شرقي.'],
            ['name' => 'شانيل بلو عطر رجالي 100ml', 'cat' => 'men-perfumes', 'brand' => 'Chanel', 'price' => 899, 'weight' => 0.3, 'desc' => 'شانيل بلو خشبي.'],
            ['name' => 'توم فورد أود وود 100ml', 'cat' => 'unisex-perfumes', 'brand' => 'Tom Ford', 'price' => 1299, 'weight' => 0.3, 'desc' => 'توم فورد أود وود.'],
            ['name' => 'أرماني Acqua di Giò', 'cat' => 'men-perfumes', 'brand' => 'Armani', 'price' => 499, 'weight' => 0.3, 'desc' => 'أرماني منعش بحري.'],
            ['name' => 'فيرساتشي إيروس 100ml', 'cat' => 'men-perfumes', 'brand' => 'Versace', 'price' => 549, 'weight' => 0.3, 'desc' => 'فيرساتشي إيروس.'],
            ['name' => 'شانيل No.5 عطر نسائي 100ml', 'cat' => 'women-perfumes', 'brand' => 'Chanel', 'price' => 1199, 'weight' => 0.3, 'desc' => 'شانيل No.5 أيقونة.'],
            ['name' => 'ديور J\'adore 100ml', 'cat' => 'women-perfumes', 'brand' => 'Dior', 'price' => 1099, 'weight' => 0.3, 'desc' => 'ديور J\'adore.'],
            ['name' => 'كريم مرطب يومي SPF30', 'cat' => 'skincare', 'brand' => 'Dior', 'price' => 349, 'weight' => 0.1, 'desc' => 'كريم مرطب SPF30.'],
            ['name' => 'سيروم فيتامين C', 'cat' => 'skincare', 'brand' => 'Dior', 'price' => 449, 'weight' => 0.05, 'desc' => 'سيروم مضاد أكسدة.'],
            ['name' => 'واقي شمس SPF50', 'cat' => 'skincare', 'brand' => 'Armani', 'price' => 199, 'weight' => 0.15, 'desc' => 'واقي شمس خفيف.'],
            ['name' => 'غسول وجه رغوي', 'cat' => 'skincare', 'brand' => 'Chanel', 'price' => 149, 'weight' => 0.2, 'desc' => 'غسول وجه لطيف.'],
            ['name' => 'كريم أساس مات', 'cat' => 'makeup', 'brand' => 'Dior', 'price' => 299, 'weight' => 0.05, 'desc' => 'كريم أساس مات.'],
            ['name' => 'أحمر شفاه مات', 'cat' => 'makeup', 'brand' => 'Chanel', 'price' => 199, 'weight' => 0.02, 'desc' => 'أحمر شفاه ثبات عالي.'],
            ['name' => 'ماسكارا حجم كثيف', 'cat' => 'makeup', 'brand' => 'Dior', 'price' => 179, 'weight' => 0.02, 'desc' => 'ماسكارا كثيفة.'],
            ['name' => 'شامبو للشعر الجاف 400ml', 'cat' => 'hair-care', 'brand' => 'Chanel', 'price' => 149, 'weight' => 0.5, 'desc' => 'شامبو مغذي.'],
            ['name' => 'بلسم للشعر 400ml', 'cat' => 'hair-care', 'brand' => 'Chanel', 'price' => 129, 'weight' => 0.4, 'desc' => 'بلسم تنعيم عميق.'],
            ['name' => 'زيت شعر أرغان 100ml', 'cat' => 'hair-care', 'brand' => 'Armani', 'price' => 99, 'weight' => 0.15, 'desc' => 'زيت أرغان مغذي.'],
            ['name' => 'معجون أسنان فاخر', 'cat' => 'personal-care', 'brand' => 'Armani', 'price' => 49, 'weight' => 0.15, 'desc' => 'معجون أسنان تبييض.'],
            ['name' => 'غسول جسم معطر 500ml', 'cat' => 'personal-care', 'brand' => 'Chanel', 'price' => 89, 'weight' => 0.6, 'desc' => 'غسول جسم رائحة فاخرة.'],
            ['name' => 'كريم يدين مرطب 75ml', 'cat' => 'personal-care', 'brand' => 'Dior', 'price' => 69, 'weight' => 0.1, 'desc' => 'كريم يدين مرطب.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // General (20) — for everything-store
    // ══════════════════════════════════════════════════════════════
    private function generalTemplates(): array
    {
        return [
            ['name' => 'آيفون 15 برو - 256GB', 'cat' => 'iphone-15', 'brand' => 'Apple', 'price' => 4599, 'weight' => 0.19, 'desc' => 'آيفون 15 برو 6.1 بوصة.'],
            ['name' => 'سامسونج جالاكسي A55', 'cat' => 'galaxy-a', 'brand' => 'Samsung', 'price' => 1499, 'weight' => 0.21, 'desc' => 'جالاكسي A55 شاشة 6.6.'],
            ['name' => 'لابتوب HP Pavilion 15', 'cat' => 'laptops-windows', 'brand' => 'HP', 'price' => 2899, 'weight' => 1.75, 'desc' => 'HP Pavilion i5.'],
            ['name' => 'سماعات JBL Tune 770NC', 'cat' => 'headphones', 'brand' => 'JBL', 'price' => 499, 'weight' => 0.22, 'desc' => 'JBL بإلغاء ضوضاء.'],
            ['name' => 'قميص رجالي كاجوال', 'cat' => 'shirts', 'brand' => 'Zara', 'price' => 129, 'weight' => 0.3, 'desc' => 'قميص كاجوال قطن.'],
            ['name' => 'فستان صيفي نسائي', 'cat' => 'dresses', 'brand' => 'H&M', 'price' => 199, 'weight' => 0.4, 'desc' => 'فستان صيفي خفيف.'],
            ['name' => 'حذاء رياضي نايكي', 'cat' => 'men-shoes', 'brand' => 'Nike', 'price' => 599, 'weight' => 0.8, 'desc' => 'حذاء رياضي مريح.'],
            ['name' => 'غسالة سامسونج 8 كجم', 'cat' => 'washing-machines', 'brand' => 'Samsung', 'price' => 1999, 'weight' => 58, 'desc' => 'غسالة 8 كجم موفرة.'],
            ['name' => 'مكنسة كهربائية', 'cat' => 'vacuum-cleaners', 'brand' => 'Philips', 'price' => 599, 'weight' => 4.5, 'desc' => 'مكنسة 1800W.'],
            ['name' => 'طقم أواني 8 قطع', 'cat' => 'cookware', 'brand' => 'Tefal', 'price' => 349, 'weight' => 2.5, 'desc' => 'طقم أواني غير لاصق.'],
            ['name' => 'دمبل قابل للتعديل 15 كجم', 'cat' => 'weights', 'brand' => 'Puma', 'price' => 449, 'weight' => 15, 'desc' => 'دمبل قابل للتعديل.'],
            ['name' => 'سجادة يوغا', 'cat' => 'yoga', 'brand' => 'Adidas', 'price' => 99, 'weight' => 0.8, 'desc' => 'سجادة يوغا 6mm.'],
            ['name' => 'ليغو 800 قطعة', 'cat' => 'building-blocks', 'brand' => 'LEGO', 'price' => 179, 'weight' => 1, 'desc' => 'ليغو 800 قطعة.'],
            ['name' => 'لعبة مونوبولي', 'cat' => 'board-games', 'brand' => 'Hasbro', 'price' => 119, 'weight' => 0.7, 'desc' => 'مونوبولي كلاسيك.'],
            ['name' => 'سيارة تحكم عن بعد', 'cat' => 'rc-toys', 'brand' => 'Hasbro', 'price' => 199, 'weight' => 0.8, 'desc' => 'سيارة تحكم سرعة.'],
            ['name' => 'عطر رجالي فاخر', 'cat' => 'men-perfumes', 'brand' => 'Armani', 'price' => 449, 'weight' => 0.3, 'desc' => 'عطر رجالي منعش.'],
            ['name' => 'كريم مرطب للوجه', 'cat' => 'skincare', 'brand' => 'Dior', 'price' => 249, 'weight' => 0.1, 'desc' => 'كريم مرطب يومي.'],
            ['name' => 'أحمر شفاه مات', 'cat' => 'makeup', 'brand' => 'Chanel', 'price' => 149, 'weight' => 0.02, 'desc' => 'أحمر شفاه ثبات.'],
            ['name' => 'شامبو للشعر 400ml', 'cat' => 'hair-care', 'brand' => 'Chanel', 'price' => 99, 'weight' => 0.4, 'desc' => 'شامبو لطيف.'],
            ['name' => 'حقيبة يد نسائية', 'cat' => 'bags', 'brand' => 'Zara', 'price' => 249, 'weight' => 0.5, 'desc' => 'حقيبة يد عملية.'],
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // Create single product
    // ══════════════════════════════════════════════════════════════
    private function createProduct(Branch $branch, array $template, int $seq): bool
    {
        $store = $branch->store;
        $warehouse = $branch->primaryWarehouse
            ?? Warehouse::where('branch_id', $branch->id)->where('is_default', true)->first()
            ?? Warehouse::where('branch_id', $branch->id)->first();

        if (!$store || !$warehouse) {
            return false;
        }

        // SKU
        $brandCode = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $template['brand']), 0, 4));
        $sku = sprintf('B%d-%s-%03d', $branch->id, $brandCode, $seq);

        // Skip if exists
        if (Product::where('sku', $sku)->exists()) {
            return false;
        }

        // Find category
        $category = Category::where('slug', $template['cat'])->first()
            ?? Category::where('depth', '>=', 2)->inRandomOrder()->first()
            ?? Category::inRandomOrder()->first();

        if (!$category) {
            return false;
        }

        // Find brand
        $brand = Brand::where('name', $template['brand'])->first()
            ?? Brand::inRandomOrder()->first();

        // Generate slug
        $slug = $this->makeUniqueSlug($template['name'], $sku);

        // Create in transaction
        return DB::transaction(function () use (
            $branch, $store, $warehouse, $template,
            $category, $brand, $sku, $slug, $seq
        ) {
            // 1) Product
            $product = Product::create([
                'uuid'               => (string) Str::uuid(),
                'branch_id'          => $branch->id,
                'store_id'           => $store->id,
                'name'               => $template['name'],
                'slug'               => $slug,
                'short_description'  => mb_substr($template['desc'], 0, 120),
                'description'        => $template['desc'] . "\n\nجودة عالية وضمان. توصيل سريع.",
                'sku'                => $sku,
                'price'              => $template['price'],
                'compare_at_price'   => rand(0, 2) === 0 ? round($template['price'] * 1.15, 2) : null,
                'cost_price'         => round($template['price'] * 0.7, 2),
                'product_type'       => 'simple',
                'has_variants'       => false,
                'is_returnable'      => true,
                'tax_rate'           => 15,
                'price_includes_tax' => true,
                'unit'               => 'قطعة',
                'weight'             => $template['weight'],
                'min_order_quantity' => 1,
                'max_order_quantity' => 10,
                'processing_days'    => 1,
                'free_shipping'      => false,
                'category_id'        => $category->id,
                'brand_id'           => $brand?->id,
                'status'             => 'active',
                'is_featured'        => $seq <= 3,
                'average_rating'     => 0,
                'total_reviews'      => 0,
                'published_at'       => now(),
            ]);

            // 2) Variant
            $quantity = rand(15, 100);
            $variant = ProductVariant::create([
                'product_id'          => $product->id,
                'sku'                 => $sku . '-V1',
                'barcode'             => (string) rand(1000000000000, 9999999999999),
                'price'               => $template['price'],
                'compare_at_price'    => $product->compare_at_price,
                'cost_price'          => round($template['price'] * 0.7, 2),
                'quantity'            => $quantity,
                'low_stock_threshold' => 10,
                'weight'              => $template['weight'],
                'is_active'           => true,
                'position'            => 0,
            ]);

            // Force reserved_quantity = 0 (not in fillable)
            DB::table('product_variants')
                ->where('id', $variant->id)
                ->update(['reserved_quantity' => 0]);

            // ═══════════════════════════════════════════════════════
            // 3) Inventory — ✅ NO branch_id (column doesn't exist!)
            // ═══════════════════════════════════════════════════════
            $inventory = Inventory::create([
                'warehouse_id'        => $warehouse->id,
                'product_id'          => $product->id,
                'variant_id'          => $variant->id,
                'quantity'            => $quantity,
                'reserved_quantity'   => 0,
                'incoming_quantity'   => 0,
                'low_stock_threshold' => 10,
                'notify_on_low_stock' => true,
                'is_active'           => true,
                'allow_backorder'     => false,
                'last_stock_in_at'    => now(),
            ]);

            // 4) Inventory transaction
            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'stock_in',
                'quantity'        => $quantity,
                'quantity_before' => 0,
                'quantity_after'  => $quantity,
                'reference_type'  => 'seeder',
                'reference_id'    => null,
                'cost_price'      => round($template['price'] * 0.7, 2),
                'total_cost'      => round($template['price'] * 0.7 * $quantity, 2),
                'notes'           => 'رصيد افتتاحي (Seeder)',
                'performed_by'    => null,
            ]);

            // 5) Attributes
            $this->attachAttributes($product, $category);

            return true;
        });
    }

    private function attachAttributes(Product $product, Category $category): void
    {
        $attributeIds = DB::table('category_attribute')
            ->where('category_id', $category->id)
            ->pluck('attribute_id')
            ->toArray();

        if (empty($attributeIds)) {
            $attributeIds = Attribute::inRandomOrder()->take(rand(2, 3))->pluck('id')->toArray();
        }

        foreach ($attributeIds as $attributeId) {
            $value = AttributeValue::where('attribute_id', $attributeId)
                ->inRandomOrder()->first();

            if (!$value) continue;

            ProductAttributeValue::firstOrCreate(
                ['product_id' => $product->id, 'attribute_id' => $attributeId],
                ['attribute_value_id' => $value->id, 'custom_value' => null]
            );
        }
    }

    private function makeUniqueSlug(string $name, string $sku): string
    {
        $slug = Str::slug($name);

        if (empty($slug)) {
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]/', '-', $sku));
        }
        if (empty($slug)) {
            $slug = 'product-' . Str::random(10);
        }

        $base = $slug;
        $i = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function reportSummary(): void
    {
        $this->command->info('');
        $this->command->info('✅ Products:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Products',              Product::count()],
                ['Product Variants',      ProductVariant::count()],
                ['Inventory Records',     Inventory::count()],
                ['Inventory Transactions', InventoryTransaction::count()],
                ['Product Attributes',    ProductAttributeValue::count()],
            ]
        );

        $this->command->info('');
        foreach (Branch::withCount('products')->get() as $b) {
            $this->command->info("  Branch #{$b->id} ({$b->store?->name}): {$b->products_count} products");
        }
    }
}