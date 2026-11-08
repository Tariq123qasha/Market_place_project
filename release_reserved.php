<?php

use Illuminate\Support\Facades\DB;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\User;

$adminId = User::whereIn('user_type', ['super_admin', 'admin'])->value('id') ?? 1;

$stats = [
    'records_updated' => 0,
    'total_released'  => 0,
    'transactions'    => 0,
];

DB::transaction(function () use (&$stats, $adminId) {

    $items = Inventory::where('reserved_quantity', '>', 0)->get();

    echo "🔍 عدد السجلات التي فيها محجوزات: " . $items->count() . "\n\n";

    foreach ($items as $inv) {

        $reserved = (int) $inv->reserved_quantity;

        if ($reserved <= 0) {
            continue;
        }

        $before = (int) $inv->quantity;

        // ✅ 1) أعد المحجوز للمخزون
        $inv->update([
            'quantity'          => $before + $reserved,
            'reserved_quantity' => 0,
        ]);

        // ✅ 2) سجّل حركة "release" للأرشيف
        try {
            InventoryTransaction::create([
                'inventory_id'    => $inv->id,
                'type'            => 'release',
                'quantity'        => $reserved,
                'quantity_before' => $before,
                'quantity_after'  => $before + $reserved,
                'notes'           => 'تحرير جماعي للمحجوزات',
                'performed_by'    => $adminId,
            ]);
            $stats['transactions']++;
        } catch (\Exception $e) {
            // تجاهل
        }

        $stats['records_updated']++;
        $stats['total_released'] += $reserved;

        $productName = $inv->product->name ?? ('ID:' . $inv->product_id);
        echo "   ✅ {$productName}: {$before} + {$reserved} (محجوز) = " . ($before + $reserved) . "\n";
    }
});

echo "\n";
echo "═══════════════════════════════════════════\n";
echo "📊 الملخص النهائي\n";
echo "═══════════════════════════════════════════\n";
echo "🔄 سجلات مُحدَّثة:   {$stats['records_updated']}\n";
echo "📦 إجمالي المحرر:   {$stats['total_released']} وحدة\n";
echo "📊 حركات مسجّلة:    {$stats['transactions']}\n";
echo "═══════════════════════════════════════════\n";
echo "✅ تم التحرير بنجاح\n";
