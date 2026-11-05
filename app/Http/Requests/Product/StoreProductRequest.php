<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isBranch();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string'],
            'sku' => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'product_type' => ['required', 'in:simple,variable,digital,service'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'length' => ['nullable', 'numeric', 'min:0'],   // ✅ تمت الإضافة
            'width' => ['nullable', 'numeric', 'min:0'],    // ✅ تمت الإضافة
            'height' => ['nullable', 'numeric', 'min:0'],   // ✅ تمت الإضافة
            'quantity' => ['nullable', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'status' => ['required', 'in:draft,active'],
            'is_featured' => ['boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string', 'max:200'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],

            // الخيارات والمتغيرات (اختيارية الآن)
            'options' => ['nullable', 'array'],
            'options.*.name' => ['nullable', 'string', 'max:50'],
            'options.*.display_type' => ['nullable', 'string', 'in:dropdown,radio,color,image'],
            'options.*.values' => ['nullable', 'array'],
            'options.*.values.*.value' => ['nullable', 'string', 'max:100'],
            'options.*.values.*.color_hex' => ['nullable', 'string', 'max:7'],
            'options.*.values.*.image' => ['nullable', 'image', 'max:2048'],

            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.quantity' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active' => ['boolean'],
            'variants.*.image' => ['nullable', 'image', 'max:2048'],
            'variants.*.label' => ['nullable', 'string'],
'variants.*.option_values_text' => ['nullable', 'array'],
'variants.*.option_values_text.*' => ['nullable', 'string'],
            // الخصائص
            'attributes' => ['nullable', 'array'],
            'attributes.*.attribute_value_id' => ['nullable', 'integer', 'exists:attribute_values,id'],
            'attributes.*.custom_value' => ['nullable', 'string', 'max:255'],
            'attributes.*.attribute_value_ids' => ['nullable', 'array'],
            'attributes.*.attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم المنتج مطلوب',
            'name.min' => 'اسم المنتج يجب أن يكون 3 أحرف على الأقل',
            'name.max' => 'اسم المنتج يجب أن لا يتجاوز 150 حرفاً',
            'price.required' => 'السعر مطلوب',
            'price.min' => 'السعر يجب أن يكون أكبر من 0',
            'price.max' => 'السعر يجب أن لا يتجاوز 999,999.99',
            'images.*.image' => 'الملف يجب أن يكون صورة',
            'images.*.max' => 'حجم الصورة يجب أن لا يتجاوز 2 ميجابايت',
            'category_id.exists' => 'التصنيف غير موجود',
            'brand_id.exists' => 'العلامة التجارية غير موجودة',
            'status.required' => 'حالة المنتج مطلوبة',
            'status.in' => 'حالة المنتج غير صحيحة',
            'attributes.*.attribute_value_id.exists' => 'قيمة الخاصية غير صحيحة',
            'attributes.*.custom_value.max' => 'القيمة المخصصة طويلة جداً',
            'length.numeric' => 'الطول يجب أن يكون رقماً',
            'width.numeric' => 'العرض يجب أن يكون رقماً',
            'height.numeric' => 'الارتفاع يجب أن يكون رقماً',
            'length.min' => 'الطول يجب أن لا يقل عن 0',
            'width.min' => 'العرض يجب أن لا يقل عن 0',
            'height.min' => 'الارتفاع يجب أن لا يقل عن 0',
        ];
    }

    protected function prepareForValidation()
    {
        // تحويل الحقول الفارغة إلى null
        $this->merge([
            'quantity' => $this->has('quantity') && $this->quantity === '' ? null : $this->quantity,
            'compare_at_price' => $this->has('compare_at_price') && $this->compare_at_price === '' ? null : $this->compare_at_price,
            'cost_price' => $this->has('cost_price') && $this->cost_price === '' ? null : $this->cost_price,
            'weight' => $this->has('weight') && $this->weight === '' ? null : $this->weight,
            'length' => $this->has('length') && $this->length === '' ? null : $this->length,
            'width' => $this->has('width') && $this->width === '' ? null : $this->width,
            'height' => $this->has('height') && $this->height === '' ? null : $this->height,
        ]);
    }

    protected function failedValidation(Validator $validator)
    {
        // عرض رسائل الخطأ والتوقف (للتطوير فقط)
        dd($validator->errors()->all());
    }
}