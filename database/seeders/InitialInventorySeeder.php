<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Models\Branch;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InitialInventorySeeder extends Seeder
{
    /**
     * تشغيل الـ Seeder.
     */
    public function run(InventoryService $inventoryService): void
    {
        // 1. التأكد من وجود مستودع (لأن الـ Service يتطلب Warehouse)
        // إذا لم يوجد أي مستودع، سنقوم بإنشاء مستودع افتراضي
        $warehouse = Warehouse::first();

        if (!$warehouse) {
            $branch = Branch::first(); // يجب أن يوجد فرع على الأقل
            if (!$branch) {
                $this->command->error('لا يوجد فروع في قاعدة البيانات! قم بتشغيل Seeders الفروع أولاً.');
                return;
            }

            $warehouse = Warehouse::create([
                'branch_id'  => $branch->id,
                'name'       => 'المستودع الرئيسي (تلقائي)',
                'code'       => 'WH-MAIN-' . rand(100, 999),
                'is_default' => true,
                'is_active'  => true,
            ]);
            $this->command->info("تم إنشاء مستودع افتراضي: {$warehouse->name}");
        }

        // 2. جلب جميع المتغيرات (Variants)
        // في نظامك، المخزون الحقيقي يُدار على مستوى الـ Variant
        $variants = ProductVariant::all();

        if ($variants->isEmpty()) {
            $this->command->warn('لا توجد متغيرات منتجات (Product Variants) لإضافة مخزون لها.');
            return;
        }

        $this->command->info("جاري توريد مخزون لـ {$variants->count()} متغير منتج...");
        $bar = $this->command->getOutput()->createProgressBar($variants->count());
        $bar->start();

        // 3. الدوران على كل Variant واستدعاء الـ Service
        foreach ($variants as $variant) {
            
            // نتحقق أولاً: هل هذا المتغير لديه سجل مخزون في هذا المستودع مسبقاً؟
            // حتى لا نقوم بمضاعفة المخزون إذا شغلنا الـ Seeder مرتين
            $exists = DB::table('inventory')
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->where('quantity', '>', 0)
                ->exists();

            if ($exists) {
                $bar->advance();
                continue; // تخطي إذا كان لديه مخزون مسبقاً
            }

            // توليد كمية عشوائية (مثلاً بين 50 و 200 قطعة)
            $quantity = rand(50, 200);

            try {
                // ✅ استدعاء الـ Service (الذي سيقوم بتسجيل InventoryTransaction وتحديث variant.quantity)
                $inventoryService->addStock(
                    $warehouse,
                    $variant,
                    $quantity,
                    [
                        'reference_type' => 'seeder',
                        'reference_id'   => 'SEED-' . date('YmdHis') . '-' . $variant->id,
                        'notes'          => 'كمية افتتاحية (Initial Stock) عبر Seeder',
                    ]
                );
            } catch (\Exception $e) {
                Log::error("فشل إضافة مخزون للمتغير ID: {$variant->id}. السبب: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('✅ تم إضافة المخزون الافتتاحي بنجاح لجميع المنتجات!');
    }
}