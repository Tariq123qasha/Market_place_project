<?php

namespace App\Observers;

use App\Models\Warehouse;

class WarehouseObserver
{
    /**
     * عند إنشاء مستودع جديد.
     */
    public function created(Warehouse $warehouse): void
    {
        $branch = $warehouse->branch;

        if (!$branch) return;

        // إذا لم يكن للفرع مستودع أساسي، عيّن هذا
        if (!$branch->primary_warehouse_id) {
            $branch->update(['primary_warehouse_id' => $warehouse->id]);
        }
    }

    /**
     * عند تحديث مستودع.
     */
    public function updated(Warehouse $warehouse): void
    {
        // إذا صار is_default = true
        if ($warehouse->wasChanged('is_default') && $warehouse->is_default) {
            $branch = $warehouse->branch;

            if ($branch) {
                $branch->update(['primary_warehouse_id' => $warehouse->id]);
            }
        }
    }

    /**
     * عند حذف مستودع.
     */
    public function deleting(Warehouse $warehouse): void
    {
        $branch = $warehouse->branch;

        if (!$branch) return;

        // إذا كان هو الأساسي
        if ($branch->primary_warehouse_id === $warehouse->id) {
            $alternative = Warehouse::where('branch_id', $branch->id)
                ->where('id', '!=', $warehouse->id)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();

            $branch->update(['primary_warehouse_id' => $alternative?->id]);
        }
    }
}