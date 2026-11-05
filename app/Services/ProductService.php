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
        
        $options = $data['options'] ?? [];
        $variants = $data['variants'] ?? [];

        // 1. إذا لم يرسل خيارات ولا متغيرات (منتج بسيط)
        if (empty($options) && empty($variants)) {
            $options = [
                [
                    'name' => 'افتراضي',
                    'display_type' => 'dropdown',
                    'values' => [ ['value' => 'قياسي', 'color_hex' => null] ],
                ],
            ];
            $variants = [
                [
                    'label' => 'قياسي',
                    'sku' => $data['sku'] ?? 'DEFAULT-' . Str::random(6),
                    'price' => $data['price'],
                    'quantity' => $data['quantity'] ?? 0,
                    'is_active' => true,
                ],
            ];
        } 
        // 2. إذا أرسل خيارات فقط بدون متغيرات (نحتفظ بخياراته ونصنع متغير افتراضي)
        elseif (!empty($options) && empty($variants)) {
            $variants = [
                [
                    'label' => 'قياسي',
                    'sku' => $data['sku'] ?? 'DEFAULT-' . Str::random(6),
                    'price' => $data['price'],
                    'quantity' => $data['quantity'] ?? 0,
                    'is_active' => true,
                ],
            ];
        }
        // 3. إذا أرسل متغيرات بدون خيارات (ننشئ خيارات تلقائياً)
        elseif (empty($options) && !empty($variants)) {
            $autoValues = [];
            foreach ($variants as $v) {
                $texts = $v['option_values_text'] ?? (isset($v['label']) ? explode(' / ', $v['label']) : []);
                foreach ($texts as $t) {
                    if (!in_array($t, $autoValues)) {
                        $autoValues[] = $t;
                    }
                }
            }
            $options = [
                [
                    'name' => 'الخيار',
                    'display_type' => 'dropdown',
                    'values' => array_map(fn($val) => ['value' => $val, 'color_hex' => null], $autoValues)
                ]
            ];
        }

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
            'product_type' => $data['product_type'] ?? 'simple',
            'has_variants' => count($variants) > 1 || !empty($data['options']),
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

        if (!empty($data['images'])) {
            $this->uploadImages($product, $data['images']);
        }

        $this->createVariants($product, $options, $variants);

        if (!empty($data['attributes'])) {
            $this->saveProductAttributes($product, $data['attributes']);
        }

        ProductAuditLog::log($product, 'created', null, $product->toArray());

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
    $oldValues = $product->only(['name', 'price', 'status', 'description']);

    $product->update([
        'name'              => $data['name'] ?? $product->name,
        'short_description' => $data['short_description'] ?? $product->short_description,
        'description'       => $data['description'] ?? $product->description,
        'sku'               => $data['sku'] ?? $product->sku,
        'price'             => $data['price'] ?? $product->price,
        'compare_at_price'  => $data['compare_at_price'] ?? $product->compare_at_price,
        'cost_price'        => $data['cost_price'] ?? $product->cost_price,
        'product_type'      => $data['product_type'] ?? $product->product_type,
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
    $deletedVariantIds = $data['deleted_variant_ids'] ?? []; // ✅ استخراج IDs المحذوفة

    // ✅ التعديل الأهم: نستدعي updateVariants إذا كانت هناك بيانات جديدة أو متغيرات محذوفة
    if (!empty($options) || !empty($variants) || !empty($deletedVariantIds)) {
        $this->updateVariants($product, $options, $variants, $deletedVariantIds);
        
        // تحديث حالة has_variants بناءً على المتغيرات المتبقية
        $product->update(['has_variants' => count($variants) > 1 || !empty($options)]);
    }

    if (isset($data['attributes'])) {
        $product->attributeValues()->delete();
        $this->saveProductAttributes($product, $data['attributes']);
    }

    ProductAuditLog::log($product, 'updated', $oldValues, $product->fresh()->toArray());

    return $product->fresh([
        'variants',
        'images',
        'options.values',
        'attributeValues.attribute',
        'attributeValues.attributeValue',
    ]);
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
    'label'      => $variantData['label'] ?? null, // ✅ حفظ التوليفة
    'sku'        => $variantData['sku'] ?? 'SKU-' . Str::random(8),
    'price'      => $variantData['price'] ?? $product->price,
    'quantity'   => $quantity,
    'image_url'  => $variantImageUrl,
    'is_active'  => $isActive,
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

private function updateVariants(Product $product, array $options, array $variantsData, array $deletedVariantIds = []): void
{
    $existingOptions = $product->options()->with('values')->get()->keyBy('name');
    $optionValueMap = [];

    // ✅ 1. بناء الخريطة من الخيارات الموجودة مسبقاً في قاعدة البيانات
    foreach ($existingOptions as $optionName => $option) {
        foreach ($option->values as $value) {
            $optionValueMap[$optionName][$value->value] = $value->id;
        }
    }

    // ✅ 2. تحديث الخيارات القادمة من الفورم (إن وجدت)
    foreach ($options as $optionIndex => $optionData) {
        $optionName = $optionData['name'];
        $option = $existingOptions->get($optionName) ?? new ProductOption(['product_id' => $product->id]);
        
        $option->fill([
            'name'         => $optionName,
            'display_type' => $optionData['display_type'] ?? 'dropdown',
            'position'     => $optionIndex,
        ])->save();

        $existingValues = $option->values->keyBy('value');
        foreach ($optionData['values'] as $valueIndex => $valueData) {
            $valueText = $valueData['value'];
            $value = $existingValues->get($valueText) ?? new ProductOptionValue(['option_id' => $option->id]);

            $imageUrl = $value->image_url;
            if (!empty($valueData['image']) && $valueData['image'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $valueData['image'];
                $filename = time() . '_opt_' . $file->getClientOriginalName();
                $file->move(public_path('products_images/options'), $filename);
                $imageUrl = asset('products_images/options/' . $filename);
            }

            $value->fill([
                'value'      => $valueText,
                'color_hex'  => $valueData['color_hex'] ?? $value->color_hex,
                'image_url'  => $imageUrl,
                'position'   => $valueIndex,
            ])->save();

            $optionValueMap[$optionName][$valueText] = $value->id;
        }
    }

    $existingVariants = $product->variants()->with('optionValues')->get()->keyBy('id');

    foreach ($variantsData as $variantData) {
        $variant = null;
        $label = $variantData['label'] ?? '';

        if (!empty($variantData['id'])) {
            $variant = $existingVariants->get($variantData['id']);
        }

        if (!$variant) {
            $variant = new ProductVariant(['product_id' => $product->id]);
        }

        $newQuantity = isset($variantData['quantity']) ? (int)$variantData['quantity'] : $variant->quantity;
        if ($variant->exists && $variant->hasInventoryMovements()) {
            $newQuantity = $variant->quantity;
        }

        if (!empty($variantData['image']) && $variantData['image'] instanceof \Illuminate\Http\UploadedFile) {
            $file = $variantData['image'];
            $filename = time() . '_var_' . $file->getClientOriginalName();
            $file->move(public_path('products_images/variants'), $filename);
            $variant->image_url = asset('products_images/variants/' . $filename);
        }

        $variant->fill([
            'label'     => $variantData['label'] ?? $variant->label,
            'sku'       => $variantData['sku'] ?? $variant->sku,
            'price'     => $variantData['price'] ?? $variant->price,
            'quantity'  => $newQuantity,
            'is_active' => $variantData['is_active'] ?? true,
        ])->save();

        // ✅ الربط الذكي
        $finalValueIds = [];
        
        if (!empty($variantData['option_values_text'])) {
            foreach ($variantData['option_values_text'] as $text) {
                foreach ($optionValueMap as $optName => $valuesMap) {
                    if (isset($valuesMap[$text])) {
                        $finalValueIds[] = $valuesMap[$text];
                    }
                }
            }
        } elseif (!empty($label)) {
            $parts = explode(' / ', $label);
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

    // 3. حذف المتغيرات المحددة
    if (!empty($deletedVariantIds)) {
        foreach ($deletedVariantIds as $variantId) {
            $variantToDelete = ProductVariant::find($variantId);
            if ($variantToDelete && $variantToDelete->product_id === $product->id && !$variantToDelete->hasInventoryMovements()) {
                $variantToDelete->delete();
            }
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
}