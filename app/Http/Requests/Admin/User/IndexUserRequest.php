<?php

namespace App\Http\Requests\Admin\User;

use App\Enums\UserStatus;
use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', \App\Models\User::class);
    }

    public function rules(): array
    {
        // أنواع الحسابات القابلة للفلترة (كل شيء عدا العميل للسرعة)
        $filterableTypes = array_diff(
            UserType::values(),
            [UserType::CUSTOMER->value]
        );

        return [
            // 🔎 البحث النصي
            'search'    => ['nullable', 'string', 'max:100'],

            // 🎛️ الفلاتر
            'user_type' => ['nullable', 'string', Rule::in($filterableTypes)],
            'status'    => ['nullable', 'string', Rule::in(UserStatus::values())],

            'email_verified' => ['nullable', 'boolean'],
            'phone_verified' => ['nullable', 'boolean'],
            'has_branch'     => ['nullable', 'boolean'], // يملك حساب branch
            'has_agent'      => ['nullable', 'boolean'], // يملك حساب delivery_agent

            // 📅 نطاق تاريخ التسجيل
            'created_from' => ['nullable', 'date', 'before_or_equal:today'],
            'created_to'   => ['nullable', 'date', 'after_or_equal:created_from'],

            // 📅 نطاق آخر دخول
            'last_login_from' => ['nullable', 'date'],
            'last_login_to'   => ['nullable', 'date', 'after_or_equal:last_login_from'],

            // ↕️ الترتيب
            'sort'  => ['nullable', 'string', Rule::in([
                'created_at', 'last_login_at', 'first_name',
                'email', 'status', 'user_type',
            ])],
            'order' => ['nullable', 'string', Rule::in(['asc', 'desc'])],

            // 📄 الصفحات
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sort'     => $this->input('sort', 'created_at'),
            'order'    => $this->input('order', 'desc'),
            'per_page' => $this->input('per_page', 20),
        ]);
    }

    /**
     * القيم بعد التحقق (نظيفة جاهزة للاستخدام)
     */
    public function filters(): array
    {
        return $this->safe()->only([
            'search', 'user_type', 'status',
            'email_verified', 'phone_verified',
            'has_branch', 'has_agent',
            'created_from', 'created_to',
            'last_login_from', 'last_login_to',
            'sort', 'order', 'per_page',
        ]);
    }
}