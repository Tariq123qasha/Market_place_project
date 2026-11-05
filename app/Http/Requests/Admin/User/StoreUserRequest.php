<?php

namespace App\Http\Requests\Admin\User;

use App\Enums\UserStatus;
use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\User::class);
    }

    public function rules(): array
    {
        // الأنواع القابلة للإنشاء من قبل super_admin
        $allowedTypes = [
            UserType::ADMIN->value,
            UserType::SUPPORT->value,
            UserType::BRANCH->value,
            UserType::DELIVERY_AGENT->value,
        ];

        // super_admin فقط يمكنه إنشاء super_admin آخر
        if ($this->user()->isSuperAdmin()) {
            $allowedTypes[] = UserType::SUPER_ADMIN->value;
        }

        return [
            // ═══════════════ البيانات الأساسية ═══════════════
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],

            'email' => [
                'nullable', 'required_without:phone',
                'email:rfc,dns', 'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'phone' => [
                'nullable', 'required_without:email',
                'string', 'max:20',
                'regex:/^[0-9+\-\s()]{6,20}$/',
                Rule::unique('users', 'phone')->whereNull('deleted_at'),
            ],
            'phone_country_code' => ['nullable', 'string', 'max:5', 'regex:/^\+\d{1,4}$/'],

            'password' => [
                'required', 'string', 'confirmed',
                Password::min(8)->letters()->numbers(),
            ],

            'user_type' => ['required', 'string', Rule::in($allowedTypes)],
            'status'    => ['required', 'string', Rule::in(UserStatus::values())],

            'avatar_url' => ['nullable', 'url', 'max:500'],

            'preferred_language' => ['nullable', 'string', 'in:ar,en'],
            'preferred_currency' => ['nullable', 'string', 'size:3'],

            // ═══════════════ بيانات الفرع (شرطي) ═══════════════
            'branch' => [
                Rule::requiredIf(fn () => $this->input('user_type') === UserType::BRANCH->value),
                'nullable', 'array',
            ],
            'branch.plan'              => ['nullable', 'string', 'max:50'],
            'branch.commission_rate'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'branch.commission_type'   => ['nullable', 'string', 'in:percentage,fixed'],

            // ═══════════════ بيانات المتجر (شرطي إذا branch) ═══════════════
            'store'                => ['nullable', 'array'],
            'store.name'           => ['nullable', 'string', 'max:150'],
            'store.description'    => ['nullable', 'string', 'max:1000'],

            // ═══════════════ بيانات المندوب (شرطي) ═══════════════
            'agent' => [
                Rule::requiredIf(fn () => $this->input('user_type') === UserType::DELIVERY_AGENT->value),
                'nullable', 'array',
            ],
            'agent.branch_id'      => ['nullable', 'integer', 'exists:branches,id'],
            'agent.employee_number'=> ['nullable', 'string', 'max:50'],
            'agent.agent_type'     => ['nullable', 'string', 'in:full_time,part_time,freelance'],
            'agent.phone'          => ['nullable', 'string', 'max:20'],
            'agent.national_id'    => ['nullable', 'string', 'max:50'],
            'agent.driver_license_number' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_type.in' => 'نوع الحساب المُختار غير مسموح.',
            'email.required_without' => 'يجب إدخال البريد الإلكتروني أو رقم الهاتف.',
            'phone.required_without' => 'يجب إدخال رقم الهاتف أو البريد الإلكتروني.',
            'branch.required_if' => 'بيانات الفرع مطلوبة عند اختيار نوع "فرع".',
            'agent.required_if' => 'بيانات المندوب مطلوبة عند اختيار نوع "مندوب توصيل".',
        ];
    }

    protected function prepareForValidation(): void
    {
        // تنظيف البريد والهاتف
        $this->merge([
            'email' => $this->filled('email') ? strtolower(trim($this->email)) : null,
            'phone' => $this->filled('phone') ? preg_replace('/[^\d+]/', '', $this->phone) : null,
        ]);
    }
}