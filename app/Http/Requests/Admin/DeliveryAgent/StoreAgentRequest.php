<?php

namespace App\Http\Requests\Admin\DeliveryAgent;

use App\Enums\Delivery\AgentType;
use App\Models\ShippingZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgentRequest extends FormRequest
{
    /**
     * الصلاحية: الأدمن فقط
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    /**
     * قواعد التحقق الكاملة
     */
    public function rules(): array
    {
        return [
            // ═══════════════════════════════════════════════════════════
            // الحساب
            // ═══════════════════════════════════════════════════════════
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                // ✅ تأكد أن المستخدم غير مرتبط بمندوب آخر
                Rule::unique('delivery_agents', 'user_id'),
            ],

            'employee_number' => [
                'required',
                'string',
                'max:50',
                'unique:delivery_agents,employee_number',
            ],

            // ═══════════════════════════════════════════════════════════
            // الفرع (إجباري)
            // ═══════════════════════════════════════════════════════════
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('status', 'active'),
            ],

            // ═══════════════════════════════════════════════════════════
            // البيانات الأساسية
            // ═══════════════════════════════════════════════════════════
            'full_name'  => ['required', 'string', 'max:150'],
            'short_name' => ['nullable', 'string', 'max:50'],
            'agent_type' => ['required', Rule::enum(AgentType::class)],
            'role_level' => ['nullable', 'in:junior,standard,senior,lead'],

            // ═══════════════════════════════════════════════════════════
            // الاتصال
            // ═══════════════════════════════════════════════════════════
            'phone'           => ['required', 'string', 'max:20'],
            'phone_alternate' => ['nullable', 'string', 'max:20'],
            'whatsapp'        => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'avatar'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // ═══════════════════════════════════════════════════════════
            // البيانات الشخصية
            // ═══════════════════════════════════════════════════════════
            'gender'      => ['nullable', 'in:male,female'],
            'birth_date'  => ['nullable', 'date', 'before:today'],
            'nationality' => ['nullable', 'string', 'max:50'],

            // ═══════════════════════════════════════════════════════════
            // KYC
            // ═══════════════════════════════════════════════════════════
            'national_id'           => ['required', 'string', 'max:30', 'unique:delivery_agents,national_id'],
            'national_id_expiry'    => ['nullable', 'date', 'after:today'],
            'national_id_front'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'national_id_back'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'driver_license_number' => ['nullable', 'string', 'max:50'],
            'driver_license_image'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'driver_license_expiry' => ['nullable', 'date', 'after:today'],

            // ═══════════════════════════════════════════════════════════
            // المركبة (JSON)
            // ═══════════════════════════════════════════════════════════
            'vehicle'                     => ['nullable', 'array'],
            'vehicle.type'                => ['nullable', 'string', 'max:50'],
            'vehicle.make'                => ['nullable', 'string', 'max:50'],
            'vehicle.model'               => ['nullable', 'string', 'max:50'],
            'vehicle.year'                => ['nullable', 'integer', 'between:1990,2100'],
            'vehicle.plate_number'        => ['nullable', 'string', 'max:20'],
            'vehicle.color'               => ['nullable', 'string', 'max:30'],
            'vehicle.registration_expiry' => ['nullable', 'date'],
            'vehicle.insurance_expiry'    => ['nullable', 'date'],

            // ═══════════════════════════════════════════════════════════
            // العنوان
            // ═══════════════════════════════════════════════════════════
            'address_id'     => ['nullable', 'integer', 'exists:addresses,id'],
            'home_latitude'  => ['nullable', 'numeric', 'between:-90,90'],
            'home_longitude' => ['nullable', 'numeric', 'between:-180,180'],

            // ═══════════════════════════════════════════════════════════
            // جهة الاتصال الطارئ
            // ═══════════════════════════════════════════════════════════
            'emergency_contact'          => ['nullable', 'array'],
            'emergency_contact.name'     => ['nullable', 'string', 'max:150'],
            'emergency_contact.relation' => ['nullable', 'string', 'max:50'],
            'emergency_contact.phone'    => ['nullable', 'string', 'max:20'],

            // ═══════════════════════════════════════════════════════════
            // المستودع الرئيسي
            // ═══════════════════════════════════════════════════════════
            'primary_warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')->where(function ($q) {
                    $q->where('branch_id', $this->input('branch_id'))
                      ->where('is_active', true);
                }),
            ],

            // ═══════════════════════════════════════════════════════════
            // مناطق الشحن
            // ═══════════════════════════════════════════════════════════
            'shipping_zone_ids'   => ['required', 'array', 'min:1'],
            'shipping_zone_ids.*' => [
                'integer',
                Rule::exists('shipping_zones', 'id')->where(function ($q) {
                    $q->where('branch_id', $this->input('branch_id'))
                      ->where('is_active', true);
                }),
            ],

            // ✅ تم الإصلاح — حذف in_array_required غير الموجود
            'primary_zone_id' => ['nullable', 'integer'],

            // ═══════════════════════════════════════════════════════════
            // ✅ المدن المخصصة — HTML native (zone_cities[6][])
            // ═══════════════════════════════════════════════════════════
            'zone_cities'     => ['nullable', 'array'],
            'zone_cities.*'   => ['nullable', 'array'],
            'zone_cities.*.*' => ['nullable', 'string', 'max:100'],

            // ═══════════════════════════════════════════════════════════
            // العقد
            // ═══════════════════════════════════════════════════════════
            'contract_type'     => ['nullable', 'in:full_time,part_time,freelance'],
            'contract_start_at' => ['nullable', 'date'],
            'contract_end_at'   => ['nullable', 'date', 'after:contract_start_at'],
            'salary_base'       => ['nullable', 'numeric', 'min:0'],

            // ═══════════════════════════════════════════════════════════
            // العمولة
            // ═══════════════════════════════════════════════════════════
            'commission_type'  => ['required', 'in:per_task,percentage,hybrid'],
            'commission_value' => ['required', 'numeric', 'min:0'],

            // ═══════════════════════════════════════════════════════════
            // البنك
            // ═══════════════════════════════════════════════════════════
            'bank_name'         => ['nullable', 'string', 'max:100'],
            'bank_iban'         => ['nullable', 'string', 'max:34'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'bank_swift'        => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * رسائل الخطأ المخصصة (عربية)
     */
    public function messages(): array
    {
        return [
            // الحساب
            'user_id.required'            => 'يجب اختيار المستخدم',
            'user_id.exists'              => 'المستخدم المحدد غير موجود',
            'user_id.unique'              => 'هذا المستخدم مرتبط بمندوب آخر',

            // الفرع
            'branch_id.required'          => 'يجب اختيار الفرع',
            'branch_id.exists'            => 'الفرع المحدد غير موجود أو غير نشط',

            // الموظف
            'employee_number.required'    => 'رقم الموظف إجباري',
            'employee_number.unique'      => 'رقم الموظف مستخدم مسبقاً',

            // البيانات الأساسية
            'full_name.required'          => 'الاسم الكامل إجباري',
            'agent_type.required'         => 'نوع المندوب إجباري',
            'phone.required'              => 'رقم الجوال إجباري',
            'national_id.required'        => 'رقم الهوية إجباري',
            'national_id.unique'          => 'رقم الهوية مسجّل مسبقاً',

            // الصور
            'avatar.image'                => 'الصورة الشخصية يجب أن تكون صورة',
            'avatar.max'                  => 'حجم الصورة الشخصية يجب أن يكون أقل من 2MB',
            'national_id_front.image'     => 'صورة الهوية (أمامي) يجب أن تكون صورة',
            'national_id_back.image'      => 'صورة الهوية (خلفي) يجب أن تكون صورة',
            'driver_license_image.image'  => 'صورة الرخصة يجب أن تكون صورة',

            // مناطق الشحن
            'shipping_zone_ids.required'  => 'يجب اختيار منطقة شحن واحدة على الأقل',
            'shipping_zone_ids.min'       => 'يجب اختيار منطقة شحن واحدة على الأقل',
            'shipping_zone_ids.*.exists'  => 'إحدى مناطق الشحن غير صالحة لهذا الفرع',

            // ✅ المدن المخصصة
            'zone_cities.array'           => 'صيغة المدن المختارة غير صحيحة',
            'zone_cities.*.array'         => 'كل منطقة يجب أن تحتوي على مصفوفة مدن',
            'zone_cities.*.*.string'      => 'اسم المدينة يجب أن يكون نصاً',
            'zone_cities.*.*.max'         => 'اسم المدينة طويل جداً (الحد 100 حرف)',

            // المستودع
            'primary_warehouse_id.exists' => 'المستودع المحدد لا يتبع الفرع المختار',

            // العمولة
            'commission_type.required'    => 'نوع العمولة إجباري',
            'commission_value.required'   => 'قيمة العمولة إجبارية',
        ];
    }

    /**
     * خصائص التحقق (للاستخدام في الرسائل)
     */
    public function attributes(): array
    {
        return [
            'full_name'              => 'الاسم الكامل',
            'short_name'             => 'الاسم المختصر',
            'agent_type'             => 'نوع المندوب',
            'phone'                  => 'رقم الجوال',
            'phone_alternate'        => 'الجوال البديل',
            'whatsapp'               => 'واتساب',
            'email'                  => 'البريد الإلكتروني',
            'avatar'                 => 'الصورة الشخصية',
            'national_id'            => 'رقم الهوية',
            'national_id_front'      => 'الهوية (أمامي)',
            'national_id_back'       => 'الهوية (خلفي)',
            'driver_license_number'  => 'رقم رخصة القيادة',
            'driver_license_image'   => 'صورة الرخصة',
            'branch_id'              => 'الفرع',
            'primary_warehouse_id'   => 'المستودع الرئيسي',
            'shipping_zone_ids'      => 'مناطق الشحن',
            'primary_zone_id'        => 'المنطقة الرئيسية',
            'zone_cities'            => 'المدن المختارة',
            'commission_type'        => 'نوع العمولة',
            'commission_value'       => 'قيمة العمولة',
        ];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * تحقق متقدم
     * ═══════════════════════════════════════════════════════════════
     * 1. primary_zone_id ضمن shipping_zone_ids
     * 2. zone_cities فقط للمناطق المختارة
     * 3. كل مدينة موجودة فعلاً في zone.cities
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validatePrimaryZone($validator);
            $this->validateZoneCities($validator);
        });
    }

    /**
     * تحقق أن primary_zone_id ضمن shipping_zone_ids
     */
    protected function validatePrimaryZone($validator): void
    {
        $primary = $this->input('primary_zone_id');
        $zones   = $this->input('shipping_zone_ids');

        if ($primary && is_array($zones)
            && !in_array((int) $primary, array_map('intval', $zones), true)
        ) {
            $validator->errors()->add(
                'primary_zone_id',
                'المنطقة الرئيسية يجب أن تكون ضمن المناطق المختارة'
            );
        }
    }

    /**
     * ✅ تحقق من المدن المختارة
     */
    protected function validateZoneCities($validator): void
    {
        $zoneCities = $this->input('zone_cities');
        $zoneIds    = $this->input('shipping_zone_ids');

        if (empty($zoneCities) || !is_array($zoneCities)) {
            return;
        }

        if (!is_array($zoneIds) || empty($zoneIds)) {
            return;
        }

        $zoneIdsInt = array_map('intval', (array) $zoneIds);

        // جلب كل المناطق مرة واحدة (لتجنب N+1)
        $zones = ShippingZone::whereIn('id', $zoneIdsInt)
            ->get()
            ->keyBy('id');

        foreach ($zoneCities as $zoneId => $cities) {
            $zoneIdInt = (int) $zoneId;

            // 1. تحقق أن المنطقة مختارة
            if (!in_array($zoneIdInt, $zoneIdsInt, true)) {
                $validator->errors()->add(
                    "zone_cities.{$zoneId}",
                    'المدن مختارة لمنطقة غير مختارة'
                );
                continue;
            }

            // 2. تحقق أن المنطقة موجودة
            $zone = $zones->get($zoneIdInt);
            if (!$zone) {
                $validator->errors()->add(
                    "zone_cities.{$zoneId}",
                    'المنطقة المحددة غير موجودة'
                );
                continue;
            }

            // 3. تحقق أن كل مدينة موجودة فعلاً في zone.cities
            if (!is_array($cities) || empty($cities)) {
                continue;
            }

            $availableCities = (array) ($zone->cities ?? []);

            // تطبيع للمقارنة (إزالة الفراغات + حالة عربية)
            $normalize = fn ($s) => mb_strtolower(trim((string) $s), 'UTF-8');
            $availableNorm = array_map($normalize, $availableCities);

            foreach ($cities as $city) {
                if (empty($city)) continue;

                $cityNorm = $normalize($city);

                if (!in_array($cityNorm, $availableNorm, true)) {
                    $validator->errors()->add(
                        "zone_cities.{$zoneId}",
                        "المدينة «{$city}» غير موجودة في منطقة «{$zone->name}»"
                    );
                }
            }
        }
    }

    /**
     * تجهيز البيانات قبل التحقق
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        // ═══════════════════════════════════════════════════════════
        // 1. تحويل القيم الفارغة إلى null
        // ═══════════════════════════════════════════════════════════
        $nullable = [
            'short_name', 'phone_alternate', 'whatsapp', 'email',
            'nationality', 'primary_zone_id', 'primary_warehouse_id',
        ];

        foreach ($nullable as $field) {
            if ($this->has($field) && !$this->filled($field)) {
                $merge[$field] = null;
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 2. cast للـ integer IDs
        // ═══════════════════════════════════════════════════════════
        if ($this->filled('primary_zone_id')) {
            $merge['primary_zone_id'] = (int) $this->input('primary_zone_id');
        }
        if ($this->filled('primary_warehouse_id')) {
            $merge['primary_warehouse_id'] = (int) $this->input('primary_warehouse_id');
        }
        if ($this->filled('branch_id')) {
            $merge['branch_id'] = (int) $this->input('branch_id');
        }
        if ($this->filled('user_id')) {
            $merge['user_id'] = (int) $this->input('user_id');
        }

        // ═══════════════════════════════════════════════════════════
        // 3. ✅ تنظيف zone_cities (HTML native: zone_cities[6][])
        // ═══════════════════════════════════════════════════════════
        if ($this->has('zone_cities')) {
            $zoneCities = $this->input('zone_cities');

            if (is_array($zoneCities)) {
                $cleaned = [];

                foreach ($zoneCities as $zoneId => $cities) {
                    $zoneIdInt = (int) $zoneId;

                    if (!is_array($cities)) {
                        continue;
                    }

                    // إزالة الفراغات + التكرار + القيم الفارغة
                    $cleanedCities = array_values(array_unique(array_filter(
                        array_map(
                            fn ($c) => is_string($c) ? trim($c) : null,
                            $cities
                        ),
                        fn ($c) => $c !== null && $c !== ''
                    )));

                    // نحتفظ بالمفتاح فقط إذا كانت هناك مدن
                    if (!empty($cleanedCities)) {
                        $cleaned[$zoneIdInt] = $cleanedCities;
                    }
                }

                $merge['zone_cities'] = $cleaned;
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 4. تنظيف shipping_zone_ids
        // ═══════════════════════════════════════════════════════════
        if ($this->has('shipping_zone_ids') && is_array($this->input('shipping_zone_ids'))) {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', $this->input('shipping_zone_ids')),
                fn ($id) => $id > 0
            )));
            $merge['shipping_zone_ids'] = $ids;
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }
}