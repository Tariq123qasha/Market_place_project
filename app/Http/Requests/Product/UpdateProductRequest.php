<?php

namespace App\Http\Requests\Product;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isBranch();
    }

    public function rules(): array
    {
        $productId = $this->route('product')->id;

        return [
            // ─── المعلومات الأساسية ───────────────────────────
            'name'              => ['required', 'string', 'min:3', 'max:150'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description'       => ['nullable', 'string'],
            'sku'               => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],

            // ─── التسعير ──────────────────────────────────────
            'price'            => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'cost_price'       => ['nullable', 'numeric', 'min:0', 'max:999999.99'],

            // ─── النوع والأبعاد ───────────────────────────────
            'product_type' => ['required', 'in:simple,variable,digital,service'],
            'weight'       => ['nullable', 'numeric', 'min:0'],
            'length'       => ['nullable', 'numeric', 'min:0'],
            'width'        => ['nullable', 'numeric', 'min:0'],
            'height'       => ['nullable', 'numeric', 'min:0'],
            'quantity'     => ['nullable', 'integer', 'min:0'],

            // ─── التصنيف ──────────────────────────────────────
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id'    => ['nullable', 'exists:brands,id'],
            'status'      => ['required', 'in:draft,active,inactive'],
            'is_featured' => ['boolean'],

            // ─── الصور ────────────────────────────────────────
            'images'   => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],

            // ─── SEO ──────────────────────────────────────────
            'meta_title'       => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string', 'max:200'],
            'meta_keywords'    => ['nullable', 'string', 'max:255'],

            // ─── الخيارات ─────────────────────────────────────
            'options'                    => ['nullable', 'array'],
            'options.*.id'               => ['nullable', 'integer', 'exists:product_options,id'],
            'options.*.name'             => ['nullable', 'string', 'max:50'],
            'options.*.display_type'     => ['nullable', 'string', 'in:dropdown,radio,color,image'],
            'options.*.values'           => ['nullable', 'array'],
            'options.*.values.*.id'      => ['nullable', 'integer', 'exists:product_option_values,id'],
            'options.*.values.*.value'   => ['nullable', 'string', 'max:100'],
            'options.*.values.*.color_hex' => ['nullable', 'string', 'max:7'],
            'options.*.values.*.image'   => ['nullable', 'image', 'max:2048'],

            // ─── المتغيرات ────────────────────────────────────
            'variants'                        => ['nullable', 'array'],
            'variants.*.id'                   => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.sku'                  => ['nullable', 'string', 'max:100'],
            'variants.*.price'                => ['nullable', 'numeric', 'min:0'],
            'variants.*.quantity'             => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active'            => ['boolean'],
            'variants.*.image'                => ['nullable', 'image', 'max:2048'],
            'variants.*.label'                => ['nullable', 'string'],
'variants.*.option_values_text' => ['nullable', 'array'],
'variants.*.option_values_text.*' => ['nullable', 'string'],
            // ✅ القواعد المُصلَحة لـ option_value_ids
            'variants.*.option_value_ids'     => ['nullable', 'array'],
            'variants.*.option_value_ids.*'   => ['nullable', 'integer', 'exists:product_option_values,id'],

            // ✅ حقل جديد لربط المتغير بالقيم الجديدة عبر المواقع
            'variants.*.option_value_indexes'       => ['nullable', 'array'],
            'variants.*.option_value_indexes.*'     => ['array'],
            'variants.*.option_value_indexes.*.*'   => ['nullable', 'integer', 'min:0'],

            // ─── حذف المتغيرات ────────────────────────────────
            'deleted_variant_ids'   => ['nullable', 'array'],
            'deleted_variant_ids.*' => ['integer', 'exists:product_variants,id'],

            // ─── الخصائص ──────────────────────────────────────
            'attributes'                         => ['nullable', 'array'],
            'attributes.*.attribute_value_id'    => ['nullable', 'integer', 'exists:attribute_values,id'],
            'attributes.*.custom_value'          => ['nullable', 'string', 'max:255'],
            'attributes.*.attribute_value_ids'   => ['nullable', 'array'],
            'attributes.*.attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                              => 'اسم المنتج مطلوب',
            'name.min'                                   => 'اسم المنتج يجب أن يكون 3 أحرف على الأقل',
            'price.required'                             => 'السعر مطلوب',
            'status.required'                            => 'حالة المنتج مطلوبة',
            'status.in'                                  => 'حالة المنتج غير صحيحة',
            'images.*.image'                             => 'الملف يجب أن يكون صورة',
            'images.*.max'                               => 'حجم الصورة يجب أن لا يتجاوز 2 ميجابايت',
            'category_id.exists'                         => 'التصنيف غير موجود',
            'brand_id.exists'                            => 'العلامة التجارية غير موجودة',
            'attributes.*.attribute_value_id.exists'     => 'قيمة الخاصية غير صحيحة',
            'attributes.*.custom_value.max'              => 'القيمة المخصصة طويلة جداً',
            'deleted_variant_ids.*.exists'               => 'أحد المتغيرات المراد حذفها غير موجود',
            'variants.*.option_value_ids.*.integer'      => 'قيمة الخيار المختارة غير صحيحة',
            'variants.*.option_value_ids.*.exists'       => 'قيمة الخيار المختارة غير موجودة',
            'length.numeric'                             => 'الطول يجب أن يكون رقماً',
            'width.numeric'                              => 'العرض يجب أن يكون رقماً',
            'height.numeric'                             => 'الارتفاع يجب أن يكون رقماً',
            'length.min'                                 => 'الطول يجب أن لا يقل عن 0',
            'width.min'                                  => 'العرض يجب أن لا يقل عن 0',
            'height.min'                                 => 'الارتفاع يجب أن لا يقل عن 0',
        ];
    }

    /**
     * تنظيف البيانات قبل التحقق.
     *
     * يتعامل مع:
     *  - تحويل الحقول الرقمية الفارغة إلى null
     *  - تنظيف option_value_ids: حذف null/""، استخراج id من objects،
     *    تحويل النصوص الرقمية، حذف التكرار وإعادة الترقيم
     */
    protected function prepareForValidation(): void
    {
        // ─── 1) الحقول الرقمية الفارغة → null ─────────────
        $numericFields = [
            'quantity', 'compare_at_price', 'cost_price',
            'weight', 'length', 'width', 'height',
        ];

        $cleanedScalars = [];
        foreach ($numericFields as $field) {
            $cleanedScalars[$field] = $this->has($field) && $this->input($field) === ''
                ? null
                : $this->input($field);
        }
        $this->merge($cleanedScalars);

        // ─── 2) تنظيف variants.option_value_ids ────────────
        $variants = $this->input('variants', []);

        if (is_array($variants)) {
            foreach ($variants as $i => $variant) {

                if (!is_array($variant)) {
                    continue;
                }

                // (أ) المصفوفة الخارجية
                if (!isset($variant['option_value_ids']) || !is_array($variant['option_value_ids'])) {
                    $variants[$i]['option_value_ids'] = [];
                    continue;
                }

                $cleaned = [];

                foreach ($variant['option_value_ids'] as $value) {

                    // تجاهل الفارغ تماماً
                    if ($value === null
                        || $value === ''
                        || (is_string($value) && trim($value) === '')) {
                        continue;
                    }

                    // استخراج id من object (Select2 / TomSelect / VueSelect)
                    if (is_array($value)) {
                        if (isset($value['id']))    { $value = $value['id']; }
                        elseif (isset($value['value'])) { $value = $value['value']; }
                    } elseif (is_object($value)) {
                        if (isset($value->id))    { $value = $value->id; }
                        elseif (isset($value->value)) { $value = $value->value; }
                    }

                    // تحويل النصوص الرقمية إلى int
                    if (is_numeric($value)) {
                        $cleaned[] = (int) $value;
                    }
                    // أي شيء آخر → يُتجاهل
                }

                // حذف التكرار + إعادة الترقيم المتسلسل
                $variants[$i]['option_value_ids'] = array_values(array_unique($cleaned));
            }

            $this->merge(['variants' => $variants]);
        }

        // ─── 3) تنظيف options (اختياري: حذف القيم الفارغة) ──
        $options = $this->input('options', []);
        if (is_array($options)) {
            foreach ($options as $i => $option) {
                if (!is_array($option)) {
                    continue;
                }

                // حذف قيم الخيارات الفارغة
                if (isset($option['values']) && is_array($option['values'])) {
                    $option['values'] = array_values(array_filter(
                        $option['values'],
                        fn ($v) => is_array($v)
                            && ((isset($v['value']) && trim((string) $v['value']) !== '')
                                || (isset($v['id']) && $v['id']))
                    ));
                    $options[$i] = $option;
                }
            }
            $this->merge(['options' => $options]);
        }
    }

    /**
     * عند فشل التحقق: عرض تفصيلي في بيئة التطوير فقط.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (app()->environment('local', 'development')) {
            dd($validator->errors()->all());
        }

        parent::failedValidation($validator);
    }
}