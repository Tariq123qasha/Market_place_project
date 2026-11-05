<?php

namespace App\Services;

use App\Models\Compare;
use App\Models\CompareItem;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CompareService
{
    /**
     * الحصول على قائمة المقارنة للعميل (أو إنشاؤها)
     */
    public function getCompare(Customer $customer): Compare
    {
        $compare = $customer->compare;

        if (!$compare) {
            $compare = $customer->compare()->create([]);
        }

        return $compare;
    }

    /**
     * إضافة / إزالة منتج من المقارنة (تبديل)
     */
    public function toggle(Customer $customer, Product $product): array
    {
        $compare = $this->getCompare($customer);

        // تحقق من التصنيف
        if ($compare->items_count > 0 && $compare->category_id !== $product->category_id) {
            return ['added' => false, 'error' => 'لا يمكن مقارنة منتجات من تصنيفات مختلفة. امسح المقارنة أولاً.'];
        }

        $existing = $compare->items()->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
            $compare->updateItemsCount();
            return ['added' => false, 'message' => 'تمت إزالة المنتج من المقارنة'];
        }

        // التحقق من الحد الأقصى (4 منتجات)
        if ($compare->items_count >= 4) {
            return ['added' => false, 'error' => 'يمكنك مقارنة 4 منتجات كحد أقصى.'];
        }

        $position = $compare->items_count;
        $compare->items()->create([
            'product_id' => $product->id,
            'position' => $position,
        ]);

        // تحديث التصنيف إذا كان أول منتج
        if ($compare->items_count === 0) {
            $compare->category_id = $product->category_id;
        }

        $compare->updateItemsCount();

        return ['added' => true, 'message' => 'تمت إضافة المنتج إلى المقارنة'];
    }

    /**
     * إزالة منتج من المقارنة
     */
    public function remove(Compare $compare, Product $product): void
    {
        $compare->items()->where('product_id', $product->id)->delete();
        $compare->updateItemsCount();

        if ($compare->items_count === 0) {
            $compare->category_id = null;
            $compare->save();
        }
    }

    /**
     * مسح المقارنة بالكامل
     */
    public function clear(Compare $compare): void
    {
        $compare->items()->delete();
        $compare->updateItemsCount();
        $compare->category_id = null;
        $compare->save();
    }

    /**
     * الحصول على بيانات المقارنة مع الخصائص المشتركة
     */
    public function getComparisonData(Compare $compare): array
{
    // ✅ تنظيف العناصر المعلّقة
    $compare->items()
        ->whereDoesntHave('product')
        ->delete();

    $items = $compare->items()
        ->with([
            'product.images',
            'product.attributeValues.attribute',
        ])
        ->orderBy('position')
        ->get();

    $products = $items
        ->pluck('product')
        ->filter()
        ->values();

    $allAttributes = collect();

    foreach ($products as $product) {
        if (!$product || !$product->relationLoaded('attributeValues')) {
            continue;
        }

        $attributeNames = $product->attributeValues
            ->filter(fn ($av) => $av && $av->attribute)
            ->pluck('attribute.name')
            ->filter()
            ->unique();

        $allAttributes = $allAttributes->merge($attributeNames);
    }

    $commonAttributes = $allAttributes->unique()->values();

    return [
        'products'   => $products,
        'attributes' => $commonAttributes,
    ];
}
}