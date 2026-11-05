<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\InventoryAlert;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    public function __construct(
        protected NotificationService $notificationService,
    ) {}

    // ═══════════════════════════════════════════════════════════════════
    // 📐 القاعدة الموحّدة (تُطبَّق في كل الدوال):
    //   - quantity_before / quantity_after  = variant.quantity
    //     (المخزون الكلي للمنتج — السجل الرئيسي)
    //   - variant.reserved_quantity          = الحجز الكلي
    //   - inventory.quantity / .reserved     = تفصيل مستودع واحد
    //   - النموذج A: quantity لا يُلمس عند الحجز
    // ═══════════════════════════════════════════════════════════════════

    /**
     * ✅ توريد مخزون — idempotent
     */
    public function addStock(Warehouse $warehouse, ProductVariant $variant, int $quantity, ?array $metadata = []): Inventory
    {
        return DB::transaction(function () use ($warehouse, $variant, $quantity, $metadata) {
            $inventory = Inventory::firstOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'product_id'   => $variant->product_id,
                    'variant_id'   => $variant->id,
                ],
                [
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                    'branch_id'         => $warehouse->branch_id,
                ]
            );

            // ✅ idempotency
            $refType = $metadata['reference_type'] ?? null;
            $refId   = $metadata['reference_id']   ?? null;

            if ($refType && $refId) {
                $exists = InventoryTransaction::where('inventory_id', $inventory->id)
                    ->where('type', 'stock_in')
                    ->where('reference_type', $refType)
                    ->where('reference_id', $refId)
                    ->exists();

                if ($exists) {
                    Log::info('addStock: already applied — skipping', [
                        'variant_id' => $variant->id, 'ref_type' => $refType, 'ref_id' => $refId,
                    ]);
                    return $inventory->fresh();
                }
            }

            // ✅ المرجع: variant.quantity
            $variantQuantityBefore = (int) $variant->quantity;

            $inventory->increment('quantity', $quantity);
            $inventory->update(['last_stock_in_at' => now()]);
            $variant->increment('quantity', $quantity);
            $variant->refresh();

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'stock_in',
                'quantity'        => $quantity,
                'quantity_before' => $variantQuantityBefore,       // ✅ variant
                'quantity_after'  => (int) $variant->quantity,     // ✅ variant
                'reference_type'  => $refType,
                'reference_id'    => $refId,
                'notes'           => $metadata['notes'] ?? 'توريد مخزون',
                'performed_by'    => auth()->id(),
            ]);

            return $inventory->fresh();
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    // reserveStock — النموذج A: reserved+=فقط (variant + inventory)
    // ═══════════════════════════════════════════════════════════════════
    public function reserveStock(Warehouse $warehouse, ProductVariant $variant, int $quantity, ?array $metadata = []): Inventory
    {
        return DB::transaction(function () use ($warehouse, $variant, $quantity, $metadata) {
            $inventory = Inventory::where([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $variant->product_id,
                'variant_id'   => $variant->id,
            ])->lockForUpdate()->firstOrFail();

            // ✅ المتاح الحقيقي (نموذج A)
            $available = (int) $inventory->quantity - (int) $inventory->reserved_quantity;

            if ($available < $quantity) {
                throw new \Exception("المخزون غير كافٍ. المتاح: {$available}, المطلوب: {$quantity}");
            }

            $variantQuantityBefore = (int) $variant->quantity;

            // ✅ reserved فقط — لا نلمس quantity
            $inventory->increment('reserved_quantity', $quantity);
            $variant->increment('reserved_quantity', $quantity);
            $variant->refresh();

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'reserve',
                'quantity'        => $quantity,
                'quantity_before' => $variantQuantityBefore,       // ✅ variant
                'quantity_after'  => (int) $variant->quantity,     // ✅ لا تغيير
                'reference_type'  => $metadata['reference_type'] ?? null,
                'reference_id'    => $metadata['reference_id']   ?? null,
                'notes'           => $metadata['notes'] ?? 'حجز مخزون',
                'performed_by'    => auth()->id(),
            ]);

            return $inventory->fresh();
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    // releaseStock — النموذج A: reserved-=فقط + حماية من السالب
    // ═══════════════════════════════════════════════════════════════════
    public function releaseStock(Warehouse $warehouse, ProductVariant $variant, int $quantity, ?array $metadata = []): Inventory
    {
        return DB::transaction(function () use ($warehouse, $variant, $quantity, $metadata) {
            $inventory = Inventory::where([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $variant->product_id,
                'variant_id'   => $variant->id,
            ])->lockForUpdate()->firstOrFail();

            // ✅ حماية: لا نُحرّر أكثر من المحجوز
            $invRelease = min((int) $inventory->reserved_quantity, $quantity);
            $varRelease = min((int) $variant->reserved_quantity, $quantity);

            if ($invRelease <= 0 && $varRelease <= 0) {
                Log::warning('releaseStock: nothing to release', [
                    'variant_id'       => $variant->id,
                    'inv_reserved'     => $inventory->reserved_quantity,
                    'variant_reserved' => $variant->reserved_quantity,
                ]);
                return $inventory->fresh();
            }

            // ⚠️ تسجيل عدم التطابق (فحص صحة البيانات)
            if ($invRelease !== $varRelease) {
                Log::error('releaseStock: reserved mismatch', [
                    'variant_id' => $variant->id,
                    'inv'        => $invRelease,
                    'var'        => $varRelease,
                ]);
            }

            $variantQuantityBefore = (int) $variant->quantity;

            // ✅ reserved فقط
            if ($invRelease > 0) $inventory->decrement('reserved_quantity', $invRelease);
            if ($varRelease > 0) $variant->decrement('reserved_quantity', $varRelease);
            $variant->refresh();

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'release',
                'quantity'        => $invRelease,
                'quantity_before' => $variantQuantityBefore,       // ✅ variant
                'quantity_after'  => (int) $variant->quantity,     // ✅ لا تغيير
                'reference_type'  => $metadata['reference_type'] ?? null,
                'reference_id'    => $metadata['reference_id']   ?? null,
                'notes'           => $metadata['notes'] ?? 'تحرير حجز',
                'performed_by'    => auth()->id(),
            ]);

            return $inventory->fresh();
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    // deductStock — خصم فعلي + تحرير حجز مطابق (نموذج A)
    // ═══════════════════════════════════════════════════════════════════
    public function deductStock(Warehouse $warehouse, ProductVariant $variant, int $quantity, ?array $metadata = []): Inventory
    {
        return DB::transaction(function () use ($warehouse, $variant, $quantity, $metadata) {
            $inventory = Inventory::where([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $variant->product_id,
                'variant_id'   => $variant->id,
            ])->lockForUpdate()->firstOrFail();       // ✅ lock

            $refType = $metadata['reference_type'] ?? null;
            $refId   = $metadata['reference_id']   ?? null;

            // ✅ idempotency guard
            if ($refType && $refId) {
                $exists = InventoryTransaction::where('inventory_id', $inventory->id)
                    ->where('type', 'stock_out')
                    ->where('reference_type', $refType)
                    ->where('reference_id', $refId)
                    ->exists();

                if ($exists) {
                    Log::info('deductStock: already deducted — skipping', [
                        'variant_id' => $variant->id, 'ref_type' => $refType, 'ref_id' => $refId,
                    ]);
                    return $inventory->fresh();
                }
            }

            // ✅ التحقق من التوفر
            if ((int) $inventory->quantity < $quantity) {
                throw new \Exception("المخزون غير كافٍ. المطلوب: {$quantity}, المتاح: {$inventory->quantity}");
            }

            // ✅ المرجع: variant.quantity (قبل التعديل)
            $variantQuantityBefore = (int) $variant->quantity;

            // ✅ خصم quantity (variant + inventory)
            $inventory->decrement('quantity', $quantity);
            $inventory->update(['last_stock_out_at' => now()]);
            $variant->decrement('quantity', $quantity);
            $variant->update(['last_stock_out_at' => now()]);

            // ✅ تحرير الحجز المطابق
            $invRelease = min((int) $inventory->fresh()->reserved_quantity, $quantity);
            $varRelease = min((int) $variant->fresh()->reserved_quantity,  $quantity);

            if ($invRelease !== $varRelease) {
                Log::error('deductStock: reserved mismatch (data drift)', [
                    'variant_id' => $variant->id,
                    'inv'        => $invRelease,
                    'var'        => $varRelease,
                ]);
            }

            if ($invRelease > 0) $inventory->decrement('reserved_quantity', $invRelease);
            if ($varRelease > 0) $variant->decrement('reserved_quantity', $varRelease);
            $variant->refresh();

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'stock_out',
                'quantity'        => -$quantity,
                'quantity_before' => $variantQuantityBefore,       // ✅ variant
                'quantity_after'  => (int) $variant->quantity,     // ✅ variant
                'reference_type'  => $refType,
                'reference_id'    => $refId,
                'notes'           => ($metadata['notes'] ?? 'خصم مخزون (بيع)') .
                                     ($varRelease > 0 ? " + تحرير حجز {$varRelease}" : ''),
                'performed_by'    => auth()->id(),
            ]);

            $this->checkLowStock($inventory->fresh());

            Log::info('✅ deductStock complete', [
                'variant_id'        => $variant->id,
                'deducted'          => $quantity,
                'reserved_released' => $varRelease,
                'var_qty_after'     => (int) $variant->quantity,
                'var_reserved_after'=> (int) $variant->reserved_quantity,
            ]);

            return $inventory->fresh();
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    // checkLowStock — مع dedupe على التنبيهات
    // ═══════════════════════════════════════════════════════════════════
    private function checkLowStock(Inventory $inventory): void
    {
        // ✅ 1) تنبيه المخزون المنخفض (مرة كل 12 ساعة)
        if ($inventory->isLowStock()) {
            $exists = InventoryAlert::where('inventory_id', $inventory->id)
                ->where('alert_type', 'low_stock')
                ->where('created_at', '>', now()->subHours(12))
                ->exists();

            if (!$exists) {
                InventoryAlert::create([
                    'inventory_id' => $inventory->id,
                    'branch_id'    => $inventory->warehouse->branch_id,
                    'alert_type'   => 'low_stock',
                    'severity'     => 'warning',
                    'message'      => "المخزون منخفض: {$inventory->product->name} ({$inventory->available_quantity} قطعة متبقية)",
                ]);
            }
        }

        // ✅ 2) تنبيه النفاد + إشعار الفرع (مرة كل 6 ساعات)
        if ($inventory->isOutOfStock()) {
            $exists = InventoryAlert::where('inventory_id', $inventory->id)
                ->where('alert_type', 'out_of_stock')
                ->where('created_at', '>', now()->subHours(6))
                ->exists();

            if (!$exists) {
                InventoryAlert::create([
                    'inventory_id' => $inventory->id,
                    'branch_id'    => $inventory->warehouse->branch_id,
                    'alert_type'   => 'out_of_stock',
                    'severity'     => 'critical',
                    'message'      => "نفد المخزون: {$inventory->product->name}",
                ]);

                try {
                    $branchUser = $inventory->warehouse->branch->user ?? null;
                    if ($branchUser) {
                        $this->notificationService->send(
                            $branchUser,
                            'low_stock',
                            'تنبيه مخزون ⚠️',
                            'نفد المخزون: ' . $inventory->product->name,
                            ['inventory_id' => $inventory->id],
                            route('branch.inventory.index')
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning('فشل إرسال إشعار المخزون: ' . $e->getMessage());
                }
            }
        }
    }
}