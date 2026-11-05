<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Inventory;
use App\Models\Warehouse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConvertSimpleProductsToVariantsSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🔄 جاري تحويل المنتجات البسيطة إلى منتجات متغيرة...');

        // جلب المنتجات التي لم يتم تحويلها بعد
        $simpleProducts = Product::where('has_variants', false)->get();
        $this->command->info("📦 تم العثور على {$simpleProducts->count()} منتج بسيط.");

        if ($simpleProducts->isEmpty()) {
            $this->command->info('✅ لا توجد منتجات بسيطة للتحويل.');
            return;
        }

        $bar = $this->command->getOutput()->createProgressBar($simpleProducts->count());
        $bar->start();

        $converted = 0;
        $failed = 0;

        foreach ($simpleProducts as $product) {
            try {
                DB::transaction(function () use ($product, &$converted) {
                    // ═══════════════════════════════════════════════════════════
                    // 1. حساب إجمالي المخزون الحالي للمنتج
                    // ═══════════════════════════════════════════════════════════
                    $inventoryTotal = (int) $product->inventory()->sum('quantity');
                    $quantity = $inventoryTotal > 0 ? $inventoryTotal : 50;

                    // ═══════════════════════════════════════════════════════════
                    // 2. إنشاء متغير جديد (Variant)
                    // ═══════════════════════════════════════════════════════════
                    $sku = $product->sku ?: 'SKU-' . $product->id . '-' . Str::random(4);
                    if (ProductVariant::where('sku', $sku)->exists()) {
                        $sku = 'SKU-' . $product->id . '-' . Str::random(6);
                    }

                    $variant = ProductVariant::create([
                        'product_id'       => $product->id,
                        'sku'              => $sku,
                        'price'            => $product->price,
                        'compare_at_price' => $product->compare_at_price,
                        'quantity'         => $quantity,
                        'is_active'        => true,
                        'position'         => 0,
                    ]);

                    // ═══════════════════════════════════════════════════════════
                    // 3. إنشاء خيار افتراضي (النوع: افتراضي)
                    // ═══════════════════════════════════════════════════════════
                    $option = ProductOption::create([
                        'product_id'   => $product->id,
                        'name'         => 'النوع',
                        'display_type' => 'radio', // ✅ تم التعديل هنا لحل مشكلة الـ ENUM
                        'position'     => 0,
                        'is_required'  => false,
                    ]);

                    $optionValue = ProductOptionValue::create([
                        'option_id' => $option->id,
                        'value'     => 'افتراضي',
                        'position'  => 0,
                    ]);

                    // ربط المتغير بالخيار
                    $variant->optionValues()->sync([$optionValue->id]);

                    // ═══════════════════════════════════════════════════════════
                    // 4. ربط سجلات المخزون القديمة بالمتغير الجديد
                    // ═══════════════════════════════════════════════════════════
                    Inventory::where('product_id', $product->id)
                        ->whereNull('variant_id')
                        ->update(['variant_id' => $variant->id]);

                    // إذا لم تكن هناك سجلات مخزون أصلاً، ننشئ واحدة
                    if (!Inventory::where('variant_id', $variant->id)->exists()) {
                        $warehouse = Warehouse::where('branch_id', $product->branch_id)
                            ->where('is_active', true)
                            ->orderByDesc('is_default')
                            ->first();

                        if ($warehouse) {
                            Inventory::create([
                                'warehouse_id'      => $warehouse->id,
                                'product_id'        => $product->id,
                                'variant_id'        => $variant->id,
                                'quantity'          => $quantity,
                                'reserved_quantity' => 0,
                                'is_active'         => true,
                            ]);
                        }
                    }

                    // ═══════════════════════════════════════════════════════════
                    // 5. تحديث المنتج ليصبح منتجاً متغيراً
                    // ═══════════════════════════════════════════════════════════
                    $product->update(['has_variants' => true]);

                    $converted++;
                });
            } catch (\Throwable $e) {
                $failed++;
                Log::error("فشل تحويل المنتج ID: {$product->id}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                $this->command->error("\n⚠️ فشل المنتج {$product->id}: {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();

        $this->command->info("✅ تم تحويل {$converted} منتج إلى منتج متغير بنجاح.");
        if ($failed > 0) {
            $this->command->warn("⚠️ فشل تحويل {$failed} منتج (راجع laravel.log).");
        }
    }
}