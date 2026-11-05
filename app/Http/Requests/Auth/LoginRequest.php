<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // المستخدم غير المسجل فقط يمكنه تسجيل الدخول
        return !auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
               // 'email:rfc,dns,filter',
                'max:255',
                'exists:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
            'remember' => [
                'boolean',
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح',
            'email.max' => 'البريد الإلكتروني يجب أن لا يتجاوز 255 حرفاً',
            'email.exists' => 'البريد الإلكتروني غير مسجل لدينا',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.string' => 'كلمة المرور يجب أن تكون نصاً',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
        ];
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'remember' => 'تذكرني',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // تنظيف البريد الإلكتروني
        if ($this->has('email')) {
            $this->merge([
                'email' => strtolower(trim($this->email)),
            ]);
        }

        // تحويل remember إلى boolean
        if ($this->has('remember')) {
            $this->merge([
                'remember' => filter_var($this->remember, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        // تسجيل محاولة فشل التحقق
        \Log::warning('Login validation failed', [
            'ip' => $this->ip(),
            'email' => $this->email ?? 'not provided',
            'errors' => $validator->errors()->toArray(),
        ]);

        if ($this->expectsJson()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'فشل التحقق من البيانات',
                'errors' => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }

    /**
     * Handle a successful validation.
     */
    protected function passedValidation(): void
    {
        // يمكن إضافة منطق إضافي بعد نجاح التحقق
    }
}