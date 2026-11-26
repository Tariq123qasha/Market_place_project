<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductImage;
use App\Models\ProductAuditLog;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

public function create(Branch $branch, array $data): Product
{
    return DB::transaction(function () use ($branch, $data) {

        $productType = $data['product_type'] ?? 'simple';
        $isVariable = $productType === 'variable';

        $options = $data['options'] ?? [];
        $variants = $data['variants'] ?? [];

        /*
        |--------------------------------------------------------------------------
        | 1. المنتج البسيط
        |--------------------------------------------------------------------------
        | ننشئ متغيراً واحداً فقط.
        | لا ننشئ ProductOption أو ProductOptionValue.
        */
        if (!$isVariable) {

            $options = [];

            $variants = [[
                'label' => 'افتراضي',
                'sku' => !empty($data['sku'])
                    ? $data['sku']
                    : 'DEFAULT-' . Str::upper(Str::random(8)),

                'price' => $data['price'],
                'compare_at_price' => $data['compare_at_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'quantity' => $data['quantity'] ?? 0,
                'is_active' => true,
            ]];
        }

        /*
        |--------------------------------------------------------------------------
        | 2. المنتج المتغير
        |--------------------------------------------------------------------------
        */
        else {

            // خيارات موجودة دون متغيرات: إنشاء متغير افتراضي
            if (!empty($options) && empty($variants)) {

                $variants = [[
                    'label' => 'افتراضي',
                    'sku' => !empty($data['sku'])
                        ? $data['sku']
                        : 'DEFAULT-' . Str::upper(Str::random(8)),

                    'price' => $data['price'],
                    'compare_at_price' => $data['compare_at_price'] ?? null,
                    'cost_price' => $data['cost_price'] ?? null,
                    'quantity' => $data['quantity'] ?? 0,
                    'is_active' => true,
                ]];
            }

            // متغيرات موجودة دون خيارات: إنشاء الخيارات تلقائياً
            elseif (empty($options) && !empty($variants)) {

                $autoValues = [];

                foreach ($variants as $variant) {

                    $texts = $variant['option_values_text']
                        ?? (isset($variant['label'])
                            ? explode(' / ', $variant['label'])
                            : []);

                    foreach ($texts as $text) {

                        $text = trim($text);

                        if ($text !== '' && !in_array($text, $autoValues, true)) {
                            $autoValues[] = $text;
                        }
                    }
                }

                if (!empty($autoValues)) {

                    $options = [[
                        'name' => 'الخيار',
                        'display_type' => 'dropdown',
                        'values' => array_map(
                            fn ($value) => [
                                'value' => $value,
                                'color_hex' => null,
                            ],
                            $autoValues
                        ),
                    ]];
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 3. إنشاء المنتج
        |--------------------------------------------------------------------------
        */

        $product = Product::create([

            'branch_id' => $branch->id,
            'store_id' => $branch->store->id,

            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . time(),

            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,

            'sku' => $data['sku'] ?? null,

            'price' => $data['price'],
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'cost_price' => $data['cost_price'] ?? null,

            'product_type' => $productType,

            // المنتج البسيط لا يمتلك متغيرات متعددة
            'has_variants' => $isVariable
                && (count($variants) > 1 || !empty($options)),

            'weight' => $data['weight'] ?? null,
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,

            'category_id' => $data['category_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,

            'status' => $data['status'] ?? 'draft',
            'is_featured' => $data['is_featured'] ?? false,

            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 4. الصور
        |--------------------------------------------------------------------------
        */

        if (!empty($data['images'])) {
            $this->uploadImages($product, $data['images']);
        }

        /*
        |--------------------------------------------------------------------------
        | 5. إنشاء المتغيرات والخيارات
        |--------------------------------------------------------------------------
        */

        $this->createVariants($product, $options, $variants);

        /*
        |--------------------------------------------------------------------------
        | 6. خصائص المنتج
        |--------------------------------------------------------------------------
        */

        if (!empty($data['attributes'])) {
            $this->saveProductAttributes($product, $data['attributes']);
        }

        /*
        |--------------------------------------------------------------------------
        | 7. سجل العمليات
        |--------------------------------------------------------------------------
        */

        ProductAuditLog::log(
            $product,
            'created',
            null,
            $product->toArray()
        );

        return $product->fresh([
            'variants',
            'images',
            'options.values',
            'attributeValues.attribute',
            'attributeValues.attributeValue',
        ]);
    });
}
public function update(Product $product, array $data): Product
{
    return DB::transaction(function () use ($product, $data) {

        $product->refresh();

        $oldValues = $product->only([
            'name',
            'price',
            'status',
            'description',
            'product_type',
        ]);

        $oldProductType = $product->product_type;
        $newProductType = $data['product_type'] ?? $oldProductType;

        // هل نحول المنتج من بسيط إلى متغير؟
        $convertingToVariable =
            $oldProductType === 'simple'
            && $newProductType === 'variable';

        $product->update([
            'name'              => $data['name'] ?? $product->name,
            'short_description' => $data['short_description'] ?? $product->short_description,
            'description'       => $data['description'] ?? $product->description,
            'sku'               => $data['sku'] ?? $product->sku,
            'price'             => $data['price'] ?? $product->price,
            'compare_at_price'  => $data['compare_at_price'] ?? $product->compare_at_price,
            'cost_price'        => $data['cost_price'] ?? $product->cost_price,
            'product_type'      => $newProductType,
            'weight'            => $data['weight'] ?? $product->weight,
            'length'            => $data['length'] ?? $product->length,
            'width'             => $data['width'] ?? $product->width,
            'height'            => $data['height'] ?? $product->height,
            'category_id'       => $data['category_id'] ?? $product->category_id,
            'brand_id'          => $data['brand_id'] ?? $product->brand_id,
            'status'            => $data['status'] ?? $product->status,
            'is_featured'       => $data['is_featured'] ?? $product->is_featured,
            'meta_title'        => $data['meta_title'] ?? $product->meta_title,
            'meta_description'  => $data['meta_description'] ?? $product->meta_description,
        ]);

        if (!empty($data['images'])) {
            $this->uploadImages($product, $data['images']);
        }

        $options = $data['options'] ?? [];
        $variants = $data['variants'] ?? [];
        $deletedVariantIds = $data['deleted_variant_ids'] ?? [];

        /*
         * عند التحويل من بسيط إلى متغير:
         * نستخدم المتغير الافتراضي الموجود مسبقاً.
         */
        if ($convertingToVariable) {

            $defaultVariant = $product->variants()
                ->lockForUpdate()
                ->orderBy('id')
                ->first();

            if ($defaultVariant) {

                if (empty($variants)) {
                    $variants = [[
                        'id' => $defaultVariant->id,
                        'label' => 'افتراضي',
                        'option_values_text' => [],
                    ]];
                } elseif (empty($variants[0]['id'])) {
                    $variants[0]['id'] = $defaultVariant->id;
                }
            }
        }

        if (
            !empty($options)
            || !empty($variants)
            || !empty($deletedVariantIds)
        ) {
            $this->updateVariants(
                $product,
                $options,
                $variants,
                $deletedVariantIds,
                $convertingToVariable
            );
        }

        // حساب الحالة النهائية بعد تنفيذ التحديث.
        $remainingVariantsCount = $product->variants()->count();
        $hasOptions = $product->options()->exists();

        $product->update([
            'has_variants' => $newProductType === 'variable'
                && ($remainingVariantsCount > 1 || $hasOptions),
        ]);

        if (isset($data['attributes'])) {
            $product->attributeValues()->delete();

            $this->saveProductAttributes(
                $product,
                $data['attributes']
            );
        }

        ProductAuditLog::log(
            $product,
            'updated',
            $oldValues,
            $product->fresh()->toArray()
        );

        return $product->fresh([
            'variants',
            'images',
            'options.values',
            'attributeValues.attribute',
            'attributeValues.attributeValue',
        ]);
    });
}

    // ==================== الدوال المساعدة ====================

    private function uploadImages(Product $product, array $images): void
    {
        foreach ($images as $index => $imageFile) {
            if (!$imageFile instanceof \Illuminate\Http\UploadedFile) continue;
            $filename = time() . '_' . $imageFile->getClientOriginalName();
            $imageFile->move(public_path('products_images'), $filename);
            $url = asset('products_images/' . $filename);
            ProductImage::create([
                'product_id' => $product->id,
                'original_url' => $url,
                'medium_url' => $url,
                'large_url' => $url,
                'position' => $index,
                'is_primary' => $index === 0,
            ]);
        }
    }

  private function createVariants(Product $product, array $options, array $variants): void
{
    $optionValueMap = [];

    foreach ($options as $optionIndex => $optionData) {
        $option = ProductOption::create([
            'product_id' => $product->id,
            'name' => $optionData['name'],
            'display_type' => $optionData['display_type'] ?? 'dropdown',
            'position' => $optionIndex,
        ]);

        foreach ($optionData['values'] as $valueIndex => $valueData) {
            $imageUrl = null;
            if (isset($valueData['image']) && $valueData['image'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $valueData['image'];
                $filename = time() . '_opt_' . $file->getClientOriginalName();
                $file->move(public_path('products_images/options'), $filename);
                $imageUrl = asset('products_images/options/' . $filename);
            }

            $value = ProductOptionValue::create([
                'option_id' => $option->id,
                'value' => $valueData['value'],
                'color_hex' => $valueData['color_hex'] ?? null,
                'image_url' => $imageUrl,
                'position' => $valueIndex,
            ]);

            $optionValueMap[$optionData['name']][$valueData['value']] = $value->id;
        }
    }

    foreach ($variants as $variantData) {
        $variantImageUrl = null;
        if (isset($variantData['image']) && $variantData['image'] instanceof \Illuminate\Http\UploadedFile) {
            $file = $variantData['image'];
            $filename = time() . '_var_' . $file->getClientOriginalName();
            $file->move(public_path('products_images/variants'), $filename);
            $variantImageUrl = asset('products_images/variants/' . $filename);
        }

        $quantity = isset($variantData['quantity']) ? (int)$variantData['quantity'] : 0;
        $isActive = $variantData['is_active'] ?? true;

  $variant = ProductVariant::create([
    'product_id' => $product->id,

    'label' => $variantData['label'] ?? null,

    'sku' => $variantData['sku']
        ?? 'SKU-' . Str::upper(Str::random(8)),

    'price' => $variantData['price'] ?? $product->price,

    'compare_at_price' => $variantData['compare_at_price']
        ?? $product->compare_at_price,

    'cost_price' => $variantData['cost_price']
        ?? $product->cost_price,

    'quantity' => $quantity,

    'image_url' => $variantImageUrl,

    'is_active' => $isActive,
]);

        // ✅ الربط الذكي: نعتمد على option_values_text التي ترسلها الواجهة
        $finalValueIds = [];
        
        if (!empty($variantData['option_values_text'])) {
            foreach ($variantData['option_values_text'] as $text) {
                foreach ($optionValueMap as $optName => $valuesMap) {
                    if (isset($valuesMap[$text])) {
                        $finalValueIds[] = $valuesMap[$text];
                    }
                }
            }
        } elseif (!empty($variantData['label'])) {
            $parts = explode(' / ', $variantData['label']);
            foreach ($optionValueMap as $optName => $valuesMap) {
                foreach ($parts as $part) {
                    if (isset($valuesMap[$part])) {
                        $finalValueIds[] = $valuesMap[$part];
                    }
                }
            }
        }

        if (!empty($finalValueIds)) {
            $variant->optionValues()->sync(array_unique($finalValueIds));
        }
    }
}

private function updateVariants(
    Product $product,
    array $options,
    array $variantsData,
    array $deletedVariantIds = [],
    bool $preserveDefaultVariant = false
): void {

    /*
    |--------------------------------------------------------------------------
    | 1. تحميل خيارات المنتج الموجودة
    |--------------------------------------------------------------------------
    */

    $existingOptions = $product->options()
        ->with('values')
        ->get()
        ->keyBy('name');

    $orderedOptions = collect();
    $optionValueMap = [];

    /*
    |--------------------------------------------------------------------------
    | 2. تحديث الخيارات والقيم
    |--------------------------------------------------------------------------
    */

    foreach ($options as $optionIndex => $optionData) {

        $optionName = trim($optionData['name'] ?? '');

        if ($optionName === '') {
            continue;
        }

        $option = $existingOptions->get($optionName);

        if (!$option) {
            $option = ProductOption::create([
                'product_id' => $product->id,
                'name' => $optionName,
                'display_type' => $optionData['display_type'] ?? 'dropdown',
                'position' => $optionIndex,
            ]);
        } else {
            $option->update([
                'display_type' => $optionData['display_type'] ?? 'dropdown',
                'position' => $optionIndex,
            ]);
        }

        $existingValues = $option->values()
            ->get()
            ->keyBy('value');

        foreach (($optionData['values'] ?? []) as $valueIndex => $valueData) {

            $valueText = trim($valueData['value'] ?? '');

            if ($valueText === '') {
                continue;
            }

            $value = $existingValues->get($valueText);

            if (!$value) {
                $value = new ProductOptionValue([
                    'option_id' => $option->id,
                ]);
            }

            $imageUrl = $value->image_url;

            if (
                !empty($valueData['image'])
                && $valueData['image'] instanceof \Illuminate\Http\UploadedFile
            ) {
                $file = $valueData['image'];

                $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                $file->move(
                    public_path('products_images/options'),
                    $filename
                );

                $imageUrl = asset('products_images/options/' . $filename);
            }

            $value->fill([
                'value' => $valueText,
                'color_hex' => $valueData['color_hex'] ?? $value->color_hex,
                'image_url' => $imageUrl,
                'position' => $valueIndex,
            ])->save();

            // الربط باستخدام معرف القيمة الفعلية.
            $optionValueMap[$option->id][$valueText] = $value->id;
        }

        $orderedOptions->push($option);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. تحميل المتغيرات الموجودة
    |--------------------------------------------------------------------------
    */

    $existingVariants = $product->variants()
        ->with('optionValues')
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

    /*
    |--------------------------------------------------------------------------
    | 4. تحديث أو إنشاء المتغيرات
    |--------------------------------------------------------------------------
    */

    foreach ($variantsData as $index => $variantData) {

        $variant = null;

        if (!empty($variantData['id'])) {
            $variant = $existingVariants->get($variantData['id']);
        }

        /*
         * عند التحويل إلى متغير:
         * إذا لم يصل ID لأول متغير، نستخدم المتغير الافتراضي.
         */
        if (!$variant && $preserveDefaultVariant && $index === 0) {

            $variant = $existingVariants->sortBy('id')->first();
        }

        $isExistingVariant = $variant !== null;

        if (!$variant) {
            $variant = new ProductVariant([
                'product_id' => $product->id,
            ]);
        }

        $hasMovements = $isExistingVariant
            && $variant->hasInventoryMovements();

        $isDefaultDuringConversion =
            $preserveDefaultVariant
            && $index === 0
            && $isExistingVariant;

        /*
         * الصورة.
         */
        if (
            !empty($variantData['image'])
            && $variantData['image'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $file = $variantData['image'];

            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

            $file->move(
                public_path('products_images/variants'),
                $filename
            );

            $variant->image_url = asset('products_images/variants/' . $filename);
        }

        /*
         * بيانات المتغير الافتراضي عند التحويل:
         * نحافظ على SKU والسعر والتكلفة والكمية.
         */
        if ($isDefaultDuringConversion) {

            $variant->label = $variantData['label'] ?? $variant->label;

        } else {

            $newQuantity = $variantData['quantity'] ?? $variant->quantity ?? 0;

            if ($hasMovements) {
                $newQuantity = $variant->quantity;
            }

            $variant->fill([
                'label' => $variantData['label'] ?? $variant->label,

                'sku' => $variantData['sku'] ?? $variant->sku
                    ?? 'SKU-' . Str::upper(Str::random(8)),

                'price' => $variantData['price'] ?? $variant->price
                    ?? $product->price,

                'compare_at_price' => $variantData['compare_at_price']
                    ?? $variant->compare_at_price,

                'cost_price' => $variantData['cost_price']
                    ?? $variant->cost_price,

                'quantity' => $newQuantity,

                'is_active' => $variantData['is_active']
                    ?? $variant->is_active
                    ?? true,
            ]);
        }

        $variant->save();

        /*
        |--------------------------------------------------------------------------
        | 5. ربط قيم الخيارات بمعرفاتها الصحيحة
        |--------------------------------------------------------------------------
        |
        | option_values_text ترسل القيم بالترتيب نفسه للخيارات.
        | لذلك نربط كل قيمة بالخيار المقابل لها بالترتيب،
        | بدلاً من البحث عن النص في جميع الخيارات.
        */

        $finalValueIds = [];

        $texts = $variantData['option_values_text'] ?? [];

        foreach ($orderedOptions as $optionIndex => $option) {

            $text = $texts[$optionIndex] ?? null;

            if ($text === null || trim((string) $text) === '') {
                continue;
            }

            $valueId = $optionValueMap[$option->id][$text] ?? null;

            if ($valueId) {
                $finalValueIds[] = $valueId;
            }
        }

        // مزامنة العلاقات حتى عند إفراغ القيم.
        $variant->optionValues()->sync(
            array_values(array_unique($finalValueIds))
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 6. حذف المتغيرات المحددة
    |--------------------------------------------------------------------------
    */

    if (!empty($deletedVariantIds)) {

        foreach ($deletedVariantIds as $variantId) {

            $variantToDelete = $product->variants()
                ->whereKey($variantId)
                ->first();

            if (!$variantToDelete) {
                continue;
            }

            // لا نحذف متغيراً لديه حركات مخزون.
            if ($variantToDelete->hasInventoryMovements()) {
                continue;
            }

            $variantToDelete->delete();
        }
    }
}

    private function saveProductAttributes(Product $product, array $attributesData): void
    {
        foreach ($attributesData as $attributeId => $valueData) {
            $attribute = \App\Models\Attribute::find($attributeId);
            if (!$attribute) continue;

            $attributeValueId = $valueData['attribute_value_id'] ?? null;
            $customValue = $valueData['custom_value'] ?? null;

            if ($attribute->type === 'multi_select' && isset($valueData['attribute_value_ids']) && is_array($valueData['attribute_value_ids'])) {
                $customValue = json_encode($valueData['attribute_value_ids']);
                $attributeValueId = null;
            } elseif ($attribute->type === 'boolean') {
                $customValue = isset($valueData['custom_value']) ? '1' : '0';
            }

            if ($attributeValueId || $customValue !== null) {
                \App\Models\ProductAttributeValue::create([
                    'product_id' => $product->id,
                    'attribute_id' => $attributeId,
                    'attribute_value_id' => $attributeValueId,
                    'custom_value' => $customValue,
                ]);
            }
        }
    }

    public function delete(Product $product): void
{
    ProductAuditLog::log($product, 'deleted', $product->toArray(), null);
    
    // ✅ حذف الصور والمتغيرات أولاً لتجنب خطأ Foreign Key
    $product->images()->delete();
    $product->variants()->delete(); 
    // $product->options()->delete(); // إذا لزم الأمر
    
    $product->delete();
}

    /**
     * ✅ تغيير حالة المنتج مع احترام إعداد `out_of_stock_behavior`.
     */
    public function changeStatus(Product $product, string $status, ?string $reason = null): void
    {
        // ✅ منع تفعيل منتج نافد إذا كان السلوك = hide
        if ($status === 'active') {
            $outOfStockBehavior = $this->settingsService->get('store', 'out_of_stock_behavior', 'hide');

            if ($outOfStockBehavior === 'hide') {
                $hasStock = $product->variants()
                    ->where('is_active', true)
                    ->where('quantity', '>', 0)
                    ->exists();

                if (!$hasStock) {
                    throw new \Exception('لا يمكن تفعيل منتج غير متوفر في المخزون (سلوك المنتجات النافدة = إخفاء).');
                }
            }
        }

        $oldStatus = $product->status;
        $product->update([
            'status' => $status,
            'rejection_reason' => $status === 'rejected' ? $reason : null,
            'published_at' => $status === 'active' && !$product->published_at ? now() : $product->published_at,
        ]);
        ProductAuditLog::log($product, 'status_changed', ['status' => $oldStatus], ['status' => $status]);
    }

    /**
     * ✅ التحقق من سلوك المنتج النافد عند تحديث المخزون.
     */
    public function handleOutOfStockBehavior(Product $product): void
    {
        $outOfStockBehavior = $this->settingsService->get('store', 'out_of_stock_behavior', 'hide');

        // إذا كان السلوك "إخفاء" والمنتج نافد → غيّر حالته
        if ($outOfStockBehavior === 'hide') {
            $hasStock = $product->variants()
                ->where('is_active', true)
                ->where('quantity', '>', 0)
                ->exists();

            if (!$hasStock && $product->status === 'active') {
                $product->update(['status' => 'out_of_stock']);
                ProductAuditLog::log($product, 'out_of_stock', ['status' => 'active'], ['status' => 'out_of_stock']);
            } elseif ($hasStock && $product->status === 'out_of_stock') {
                $product->update(['status' => 'active']);
                ProductAuditLog::log($product, 'back_in_stock', ['status' => 'out_of_stock'], ['status' => 'active']);
            }
        }
        // إذا كان السلوك "show_notify" → لا نغيّر الحالة، فقط نُظهر التنبيه في الواجهة
    }

    /**
     * ✅ التحقق من كيفية عرض السعر (شامل/غير شامل الضريبة).
     */
    public function getPriceDisplayMode(): string
    {
        return $this->settingsService->get('store', 'price_display', 'including_tax');
    }

    /**
     * ✅ حساب السعر النهائي للعرض مع احترام إعداد price_display.
     */
    public function getDisplayPrice(Product $product): float
    {
        $priceDisplay = $this->getPriceDisplayMode();
        $price = $product->price;

        if ($priceDisplay === 'excluding_tax' && $product->tax_rate > 0) {
            // السعر المخزن يشمل الضريبة، نعيد السعر بدونها
            return round($price / (1 + $product->tax_rate / 100), 2);
        }

        return $price;
    }
    // ═══════════════════════════════════════════════════════════════
// 💰 إدارة الأسعار والتكلفة
// ═══════════════════════════════════════════════════════════════

/**
 * ✅ المتوسط المرجح المتحرك — يُستدعى بعد addStock
 */
public function applyWeightedAverageCost(
    ProductVariant $variant,
    int $oldQty,
    int $incomingQty,
    float $incomingCost,
    string $reason = 'توريد مخزون — متوسط مرجح'
): array {
    $oldCost = (float) ($variant->cost_price ?? 0);

    $newCost = ($oldQty <= 0 || $oldCost <= 0)
        ? round($incomingCost, 2)
        : round((($oldQty * $oldCost) + ($incomingQty * $incomingCost)) / ($oldQty + $incomingQty), 2);

    if (abs($newCost - $oldCost) < 0.01 && $oldCost > 0) {
        return ['old' => $oldCost, 'new' => $oldCost, 'changed' => false];
    }

    $variant->update(['cost_price' => $newCost]);
    $product = $variant->product;

    // مزامنة تكلفة المنتج عند عدم وجود متغيرات متعددة
    if ($product) {
        $shouldSync = ! $product->has_variants || $product->variants()->count() === 1;
        if ($shouldSync) {
            $oldProductCost = (float) ($product->cost_price ?? 0);
            $product->update(['cost_price' => $newCost]);
            $this->logPriceHistory($product, null, 'cost_price', $oldProductCost, $newCost, $reason, 'stock_in');
        }
    }

    $this->logPriceHistory($product, $variant, 'cost_price', $oldCost, $newCost, $reason, 'stock_in');

    return ['old' => $oldCost, 'new' => $newCost, 'changed' => true];
}

/**
 * ✅ تحديث حقل سعر واحد (فردي/جماعي)
 */
public function updatePriceField(
    Product $product,
    ?ProductVariant $variant,
    string $field,
    float $oldValue,
    float $newValue,
    ?string $reason = null,
    string $source = 'manual'
): bool {
    if (abs($newValue - $oldValue) < 0.01) return false;

    if ($variant) $variant->update([$field => $newValue]);
    else          $product->update([$field => $newValue]);

    $this->logPriceHistory($product, $variant, $field, $oldValue, $newValue, $reason, $source);
    ProductAuditLog::log($product, 'price_updated', [$field => $oldValue], [$field => $newValue]);

    return true;
}

/**
 * ✅ تسجيل تاريخ الأسعار
 */
public function logPriceHistory(
    ?Product $product,
    ?ProductVariant $variant,
    string $priceType,
    float $oldPrice,
    float $newPrice,
    ?string $reason = null,
    string $source = 'manual'
): void {
    if (! $product) return;
    if (! \Schema::hasTable('product_price_histories')) return;

    try {
        DB::table('product_price_histories')->insert([
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'price_type' => $priceType,
            'old_price'  => $oldPrice,
            'new_price'  => $newPrice,
            'changed_by' => auth()->id(),
            'reason'     => $reason ?? 'تحديث سعر',
            'source'     => $source,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } catch (\Throwable $e) {
        \Log::warning('فشل تسجيل سجل السعر: ' . $e->getMessage());
    }
}

/**
 * ✅ التحديث الجماعي — منطق كامل في Service
 */
public function bulkUpdatePrices(Branch $branch, array $payload): array
{
    $changes = [];

    DB::transaction(function () use ($branch, $payload, &$changes) {
        $products = Product::where('branch_id', $branch->id)
            ->whereIn('id', $payload['product_ids'])
            ->with('variants')
            ->get();

        foreach ($products as $product) {
            $useVariants = $payload['target'] === 'variant'
                || ($payload['target'] === 'auto' && $product->variants->isNotEmpty());

            if ($useVariants && $product->variants->isNotEmpty()) {
                foreach ($product->variants as $variant) {
                    $old = (float) ($variant->{$payload['field']} ?? 0);
                    $new = $this->calculateNewPrice($old, $payload['action'], (float) $payload['value']);

                    if ($this->updatePriceField(
                        $product, $variant, $payload['field'], $old, $new,
                        $payload['reason'] ?? 'تحديث جماعي', 'bulk'
                    )) {
                        $changes[] = [
                            'product_id' => $product->id,
                            'variant_id' => $variant->id,
                            'field'      => $payload['field'],
                            'new'        => $new,
                        ];
                    }
                }
            } else {
                $old = (float) ($product->{$payload['field']} ?? 0);
                $new = $this->calculateNewPrice($old, $payload['action'], (float) $payload['value']);

                if ($this->updatePriceField(
                    $product, null, $payload['field'], $old, $new,
                    $payload['reason'] ?? 'تحديث جماعي', 'bulk'
                )) {
                    $changes[] = [
                        'product_id' => $product->id,
                        'variant_id' => null,
                        'field'      => $payload['field'],
                        'new'        => $new,
                    ];
                }
            }
        }
    });

    return $changes;
}

/**
 * ✅ حاسبة القيمة الجديدة
 */
public function calculateNewPrice(float $old, string $action, float $value): float
{
    $new = match ($action) {
        'set'          => $value,
        'increase_pct' => $old * (1 + $value / 100),
        'decrease_pct' => $old * (1 - $value / 100),
        'increase_amt' => $old + $value,
        'decrease_amt' => max(0, $old - $value),
    };
    return round(max(0, $new), 2);
}

/**
 * ✅ بناء استعلام صفحة الأسعار
 */
/**
 * ✅ بناء استعلام صفحة الأسعار
 */
public function pricingQuery(Branch $branch, array $filters)
{
    $q = Product::where('branch_id', $branch->id)
        ->with([
            // ✅ أُعيد wholesale_price — أصبح موجودًا في variants
            'variants:id,product_id,sku,label,price,cost_price,compare_at_price,wholesale_price,quantity,is_active',
            'category:id,name',
        ])
        ->select([
            'id', 'name', 'sku', 'category_id', 'status', 'has_variants',
            'price', 'cost_price', 'compare_at_price', 'wholesale_price',
        ]);

    if (!empty($filters['search'])) {
        $s = trim($filters['search']);
        $q->where(function ($sub) use ($s) {
            $sub->where('name', 'like', "%{$s}%")
                ->orWhere('sku', 'like', "%{$s}%")
                ->orWhereHas('variants', fn($v) => $v->where('sku', 'like', "%{$s}%"));
        });
    }

    if (!empty($filters['category_id'])) $q->where('category_id', $filters['category_id']);
    if (!empty($filters['status']))      $q->where('status', $filters['status']);

    return $q->orderBy('name');
}
}