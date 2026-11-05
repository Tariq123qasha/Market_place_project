<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AddStockToZeroQuantityProductsSeeder extends Seeder
{
    public function run(InventoryService $inventoryService): void
    {
        // ═══════════════════════════════════════════════════════════════
        // 1. تصحيح المنتجات التي تدعي أن لها متغيرات وهي لا تمتلك أي متغير
        // ═══════════════════════════════════════════════════════════════
        $this->command->info('🔧 جاري فحص المنتجات التي لا تمتلك متغيرات فعلية...');
        $brokenProducts = Product::where('has_variants', true)->doesntHave('variants')->get();
        foreach ($brokenProducts as $bp) {
            $bp->update(['has_variants' => false]);
        }
        if ($brokenProducts->count() > 0) {
            $this->command->warn("تم تصحيح {$brokenProducts->count()} منتج ليكون منتجاً بسيطاً.");
        }

        $totalAdded = 0;
        $failedCount = 0;

        // ═══════════════════════════════════════════════════════════════
        // 2. المنتجات البسيطة (has_variants = false)
        // ═══════════════════════════════════════════════════════════════
        $this->command->info('🔍 جاري البحث عن المنتجات البسيطة التي لا تمتلك مخزوناً...');

        // ملاحظة: بما أن التشغيل السابق قد يكون رفع الكمية لـ 50 بدون تسجيل حركة،
        // سنبحث الآن عن المنتجات التي كميتها صفر أو التي لا تمتلك سجل حركة.
        $simpleProducts = Product::where('has_variants', false)
            ->whereDoesntHave('inventory', function ($q) {
                $q->where('quantity', '>', 0);
            })
            ->get();

        $this->command->info("📦 تم العثور على {$simpleProducts->count()} منتج بسيط بحاجة إلى مخزون.");

        if ($simpleProducts->count() > 0) {
            $bar = $this->command->getOutput()->createProgressBar($simpleProducts->count());
            $bar->start();

            foreach ($simpleProducts as $product) {
                try {
                    DB::transaction(function () use ($product, &$totalAdded) {
                        $branchId = $product->branch_id;
                        if (!$branchId) throw new \Exception('المنتج غير مرتبط بأي فرع.');

                        // إنشاء مستودع تلقائي إذا لم يكن موجوداً
                        $warehouse = Warehouse::where('branch_id', $branchId)
                            ->where('is_active', true)
                            ->orderByDesc('is_default')
                            ->first();

                        if (!$warehouse) {
                            $warehouse = Warehouse::create([
                                'branch_id'  => $branchId,
                                'name'       => 'المستودع الرئيسي',
                                'code'       => 'WH-' . rand(1000, 9999),
                                'is_default' => true,
                                'is_active'  => true,
                            ]);
                        }

                        // إنشاء سجل المخزون
                        $inventory = Inventory::firstOrCreate(
                            [
                                'warehouse_id' => $warehouse->id,
                                'product_id'   => $product->id,
                                'variant_id'   => null,
                            ],
                            [
                                'quantity'          => 0,
                                'reserved_quantity' => 0,
                                'is_active'         => true,
                            ]
                        );

                        $before = (int) $inventory->quantity;
                        $inventory->update(['quantity' => $before + 50]);
                        $after = (int) $inventory->fresh()->quantity;

                        // ✅ إصلاح: reference_id يجب أن يكون رقماً (نستخدم ID المنتج)
                        InventoryTransaction::create([
                            'inventory_id'    => $inventory->id,
                            'type'            => 'stock_in',
                            'quantity'        => 50,
                            'quantity_before' => $before,
                            'quantity_after'  => $after,
                            'reference_type'  => 'seeder_initial_stock',
                            'reference_id'    => $product->id, // 👈 إصلاح الخطأ هنا
                            'notes'           => 'إضافة كمية افتتاحية 50 قطعة (منتج بسيط)',
                            'performed_by'    => null,
                        ]);

                        $totalAdded++;
                    });
                } catch (\Throwable $e) {
                    $failedCount++;
                    Log::error("فشل إضافة مخزون للمنتج البسيط ID: {$product->id}", ['error' => $e->getMessage()]);
                    $this->command->error("\n⚠️ فشل للمنتج {$product->id}: {$e->getMessage()}");
                }
                $bar->advance();
            }
            $bar->finish();
            $this->command->newLine();
        }

        // ═══════════════════════════════════════════════════════════════
        // 3. المنتجات ذات المتغيرات
        // ═══════════════════════════════════════════════════════════════
        $this->command->info('🔍 جاري البحث عن المتغيرات التي كميتها صفر...');
        $variants = ProductVariant::where('quantity', 0)->get();
        $this->command->info("📦 تم العثور على {$variants->count()} متغير بحاجة إلى مخزون.");

        if ($variants->count() > 0) {
            $bar = $this->command->getOutput()->createProgressBar($variants->count());
            $bar->start();

            foreach ($variants as $variant) {
                try {
                    DB::transaction(function () use ($variant, $inventoryService, &$totalAdded) {
                        if (!$variant->is_active) {
                            $variant->update(['is_active' => true]);
                        }

                        $branchId = $variant->product?->branch_id;
                        if (!$branchId) throw new \Exception('المنتج غير مرتبط بأي فرع.');

                        $warehouse = Warehouse::where('branch_id', $branchId)
                            ->where('is_active', true)
                            ->orderByDesc('is_default')
                            ->first();

                        if (!$warehouse) {
                            $warehouse = Warehouse::create([
                                'branch_id'  => $branchId,
                                'name'       => 'المستودع الرئيسي',
                                'code'       => 'WH-' . rand(1000, 9999),
                                'is_default' => true,
                                'is_active'  => true,
                            ]);
                        }

                        $inventoryService->addStock(
                            $warehouse,
                            $variant,
                            50,
                            [
                                'reference_type' => 'seeder_initial_stock',
                                'reference_id'   => $variant->id, // 👈 إصلاح الخطأ هنا
                                'notes'          => 'إضافة كمية افتتاحية 50 قطعة عبر Seeder',
                            ]
                        );

                        $totalAdded++;
                    });
                } catch (\Throwable $e) {
                    $failedCount++;
                    Log::error("فشل إضافة مخزون للمتغير ID: {$variant->id}", ['error' => $e->getMessage()]);
                    $this->command->error("\n⚠️ فشل للمتغير {$variant->id}: {$e->getMessage()}");
                }
                $bar->advance();
            }
            $bar->finish();
            $this->command->newLine();
        }

        // ═══════════════════════════════════════════════════════════════
        // النتائج
        // ═══════════════════════════════════════════════════════════════
        $this->command->info("✅ تمت إضافة المخزون بنجاح لـ {$totalAdded} منتج/متغير.");
        if ($failedCount > 0) {
            $this->command->warn("⚠️ فشلت العملية لـ {$failedCount} عنصر (راجع laravel.log).");
        }
    }
}