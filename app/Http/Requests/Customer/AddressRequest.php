<?php

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddressRequest extends FormRequest
{
    /**
     * ✅ السماح للعميل أو المندوب
     */
    public function authorize(): bool
    {
        if (!auth()->check()) return false;

        $user = auth()->user();

        return $user->customer !== null
            || $user->deliveryAgent !== null;
    }

    /**
     * ✅ قواعد التحقق
     *
     * ملاحظة: `district` أصبح nullable لأن الخريطة قد لا تُعبّئه دائماً.
     * التحقق الحقيقي من التغطية يتم في Controller.
     */
    public function rules(): array
    {
        return [
            // ═══ البيانات الأساسية ═══
            'type'            => ['nullable', 'in:home,work,other'],
            'label'           => ['nullable', 'string', 'max:100'],
            'full_name'       => ['required', 'string', 'max:150'],
            'phone'           => ['required', 'string', 'max:20'],
            'phone_alternate' => ['nullable', 'string', 'max:20'],

            // ═══ العنوان ═══
            'country'          => ['nullable', 'string', 'max:100'],
            'country_code'     => ['nullable', 'string', 'size:2'],
            'city'             => ['required', 'string', 'max:100'],
            'state_province'   => ['nullable', 'string', 'max:100'],
            'district'         => ['nullable', 'string', 'max:100'],   // ✅ اختياري
            'street'           => ['nullable', 'string', 'max:255'],
            'building_number'  => ['nullable', 'string', 'max:20'],
            'apartment_number' => ['nullable', 'string', 'max:20'],
            'floor_number'     => ['nullable', 'string', 'max:20'],
            'postal_code'      => ['nullable', 'string', 'max:20'],
            'additional_directions' => ['nullable', 'string', 'max:500'],

            // ═══ الإحداثيات ═══
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],

            // ═══ الخيارات ═══
            'is_default_shipping' => ['nullable', 'boolean'],
            'is_default_billing'  => ['nullable', 'boolean'],
        ];
    }

    /**
     * ✅ رسائل الخطأ
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'الاسم الكامل مطلوب',
            'phone.required'     => 'رقم الهاتف مطلوب',
            'city.required'      => 'المدينة مطلوبة',
            'latitude.required'  => 'يجب تحديد موقعك على الخريطة',
            'latitude.between'   => 'خط العرض خارج النطاق الصحيح',
            'longitude.required' => 'يجب تحديد موقعك على الخريطة',
            'longitude.between'  => 'خط الطول خارج النطاق الصحيح',
        ];
    }

    /**
     * ✅ أسماء الحقول
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'الاسم الكامل',
            'phone'     => 'رقم الهاتف',
            'city'      => 'المدينة',
            'district'  => 'الحي',
            'latitude'  => 'خط العرض',
            'longitude' => 'خط الطول',
        ];
    }

    /**
     * ✅ تجهيز البيانات قبل التحقق
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        // تحويل القيم الفارغة إلى null
        $nullable = [
            'type', 'label', 'phone_alternate', 'country',
            'state_province', 'street', 'building_number',
            'apartment_number', 'floor_number', 'postal_code',
            'additional_directions',
        ];

        foreach ($nullable as $field) {
            if ($this->has($field) && !$this->filled($field)) {
                $merge[$field] = null;
            }
        }

        // Cast للأرقام
        if ($this->filled('latitude')) {
            $merge['latitude'] = (float) $this->input('latitude');
        }
        if ($this->filled('longitude')) {
            $merge['longitude'] = (float) $this->input('longitude');
        }

        // Checkbox
        $merge['is_default_shipping'] = $this->boolean('is_default_shipping');
        $merge['is_default_billing']  = $this->boolean('is_default_billing');

        // Default country
        $defaultCountry = config('maps.default_country', 'YE');
        $countryNames = [
            'YE' => 'اليمن',
            'SA' => 'السعودية',
            'AE' => 'الإمارات',
            'EG' => 'مصر',
        ];

        if (!$this->filled('country_code')) {
            $merge['country_code'] = $defaultCountry;
        }
        if (!$this->filled('country')) {
            $merge['country'] = $countryNames[$defaultCountry] ?? $defaultCountry;
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * ✅ عند فشل التحقق: إرجاع JSON مع تفاصيل الأخطاء (لـ AJAX)
     *
     * هذا يمنع ظهور "فشل التحقق من البيانات" العامة،
     * ويُظهر الرسالة الحقيقية + قائمة الأخطاء للـ JS.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->ajax()) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first() ?: 'تحقق من البيانات',
                    'errors'  => $validator->errors()->toArray(),
                ], 422)
            );
        }

        parent::failedValidation($validator);
    }

    /**
     * ✅ عند فشل authorize: إرجاع JSON بدل الصفحة الحمراء
     */
    protected function failedAuthorization(): void
    {
        if ($this->expectsJson() || $this->ajax()) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بإضافة عنوان — تحقق من تسجيل الدخول.',
                ], 403)
            );
        }

        parent::failedAuthorization();
    }
}