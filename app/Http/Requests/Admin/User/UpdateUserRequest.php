<?php

namespace App\Http\Requests\Admin\User;

use App\Enums\UserStatus;
use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user->id;

        // الأنواع القابلة للتعديل
        $allowedTypes = [
            UserType::ADMIN->value,
            UserType::SUPPORT->value,
            UserType::BRANCH->value,
            UserType::DELIVERY_AGENT->value,
        ];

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
                Rule::unique('users', 'email')
                    ->whereNull('deleted_at')
                    ->ignore($userId),
            ],
            'phone' => [
                'nullable', 'required_without:email',
                'string', 'max:20',
                'regex:/^[0-9+\-\s()]{6,20}$/',
                Rule::unique('users', 'phone')
                    ->whereNull('deleted_at')
                    ->ignore($userId),
            ],
            'phone_country_code' => ['nullable', 'string', 'max:5', 'regex:/^\+\d{1,4}$/'],

            // ⚠️ كلمة المرور اختيارية عند التحديث
            'password' => [
                'nullable', 'string', 'confirmed',
                Password::min(8)->letters()->numbers(),
            ],

            // ⚠️ لا يمكن تغيير نوع الحساب — هذا قرار تصميمي
            // (إذا أردت السماح، فعّل القاعدة التالية)
            // 'user_type' => ['required', 'string', Rule::in($allowedTypes)],

            'status' => ['required', 'string', Rule::in(UserStatus::values())],

            'avatar_url' => ['nullable', 'url', 'max:500'],

            'preferred_language' => ['nullable', 'string', 'in:ar,en'],
            'preferred_currency' => ['nullable', 'string', 'size:3'],

            // ═══════════════ بيانات الفرع (اختياري عند التحديث) ═══════════════
            'branch'                => ['nullable', 'array'],
            'branch.plan'           => ['nullable', 'string', 'max:50'],
            'branch.commission_rate'=> ['nullable', 'numeric', 'min:0', 'max:100'],

            'store'             => ['nullable', 'array'],
            'store.name'        => ['nullable', 'string', 'max:150'],
            'store.description' => ['nullable', 'string', 'max:1000'],

            // ═══════════════ بيانات المندوب (اختياري) ═══════════════
            'agent'                => ['nullable', 'array'],
            'agent.branch_id'      => ['nullable', 'integer', 'exists:branches,id'],
            'agent.employee_number'=> ['nullable', 'string', 'max:50'],
            'agent.agent_type'     => ['nullable', 'string', 'in:full_time,part_time,freelance'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? strtolower(trim($this->email)) : null,
            'phone' => $this->filled('phone') ? preg_replace('/[^\d+]/', '', $this->phone) : null,
        ]);
    }
}