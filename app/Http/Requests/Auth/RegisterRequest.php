<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterRequest extends FormRequest
{
    /**
     * من يحق له استخدام هذا الطلب؟
     * لا يُسمح للمسجلين بفتح صفحة التسجيل.
     */
    public function authorize(): bool
    {
        return ! auth()->check();
    }

    /**
     * ✅ دمج بادئة الدولة مع رقم الهاتف + ضبط user_type الافتراضي
     * قبل تشغيل قواعد التحقق.
     */
    protected function prepareForValidation(): void
    {
        // 1) دمج بادئة الدولة مع رقم الهاتف (إن وُجدا)
        if ($this->filled('phone') && $this->filled('phone_country_code')) {
            $code  = trim($this->input('phone_country_code'));
            $phone = preg_replace('/\D+/', '', (string) $this->input('phone')); // أرقام فقط

            if ($phone !== '') {
                // إزالة صفر البداية (شائع في الأرقام العربية)
                $phone = ltrim($phone, '0');

                $this->merge([
                    'phone' => $code . $phone,
                ]);
            }
        }

        // 2) ضمان وجود user_type (افتراضياً customer)
        //    حتى لو لم يُرسل من النموذج، لا يفشل التحقق.
        if (! $this->filled('user_type')) {
            $this->merge([
                'user_type' => 'customer',
            ]);
        }

        // 3) تطبيع البريد الإلكتروني (trim + lowercase)
        if ($this->filled('email')) {
            $this->merge([
                'email' => mb_strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * قواعد التحقق.
     */
    public function rules(): array
    {
        return [
            'first_name' => [
                'required',
                'string',
                'min:2',
                'max:50',
            ],

            'last_name' => [
                'required',
                'string',
                'min:2',
                'max:50',
            ],

            'email' => [
                'required',
                'string',
                'email:rfc,dns',
                'max:255',
                Rule::unique('users', 'email')->withoutTrashed(),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
                // رقم دولي يبدأ بـ + ثم 6-15 رقماً
                'regex:/^\+?[0-9]{6,15}$/',
                Rule::unique('users', 'phone')->withoutTrashed(),
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
            ],

            'password_confirmation' => [
                'required',
                'string',
                'same:password',
            ],

            // customer فقط للتسجيل العام (branch عبر مسار خاص لاحقاً)
            'user_type' => [
                'nullable',
                Rule::in(['customer', 'branch']),
            ],

            'terms' => [
                'required',
                'accepted',
            ],

            // الصورة الشخصية (اختياري)
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:2048', // 2MB
                'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000',
            ],
        ];
    }

    /**
     * رسائل الأخطاء بالعربية.
     */
    public function messages(): array
    {
        return [
            // الاسم الأول
            'first_name.required' => 'الاسم الأول مطلوب',
            'first_name.string'   => 'الاسم الأول يجب أن يكون نصاً',
            'first_name.min'      => 'الاسم الأول يجب أن يكون حرفين على الأقل',
            'first_name.max'      => 'الاسم الأول يجب ألا يتجاوز 50 حرفاً',

            // الاسم الأخير
            'last_name.required' => 'الاسم الأخير مطلوب',
            'last_name.string'   => 'الاسم الأخير يجب أن يكون نصاً',
            'last_name.min'      => 'الاسم الأخير يجب أن يكون حرفين على الأقل',
            'last_name.max'      => 'الاسم الأخير يجب ألا يتجاوز 50 حرفاً',

            // البريد الإلكتروني
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.string'   => 'البريد الإلكتروني يجب أن يكون نصاً',
            'email.email'    => 'صيغة البريد الإلكتروني غير صحيحة',
            'email.max'      => 'البريد الإلكتروني طويل جداً',
            'email.unique'   => 'البريد الإلكتروني مستخدم مسبقاً',

            // الهاتف
            'phone.string' => 'رقم الهاتف يجب أن يكون نصاً',
            'phone.max'    => 'رقم الهاتف طويل جداً',
            'phone.regex'  => 'صيغة رقم الهاتف غير صحيحة',
            'phone.unique' => 'رقم الهاتف مستخدم مسبقاً',

            // كلمة المرور
            'password.required'  => 'كلمة المرور مطلوبة',
            'password.confirmed' => 'كلمة المرور غير متطابقة',
            'password.min'       => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',

            'password_confirmation.required' => 'تأكيد كلمة المرور مطلوب',
            'password_confirmation.same'     => 'تأكيد كلمة المرور غير مطابق',

            // نوع الحساب
            'user_type.in' => 'نوع الحساب غير صحيح',

            // الشروط
            'terms.required' => 'يجب الموافقة على الشروط والأحكام',
            'terms.accepted' => 'يجب الموافقة على الشروط والأحكام',

            // الصورة
            'avatar.image'      => 'الملف المرفوع يجب أن يكون صورة',
            'avatar.mimes'      => 'الصورة يجب أن تكون بصيغة jpeg, png, jpg, gif, أو webp',
            'avatar.max'        => 'حجم الصورة يجب ألا يتجاوز 2 ميجابايت',
            'avatar.dimensions' => 'أبعاد الصورة غير مقبولة (الحد الأدنى 64×64 والحد الأقصى 4000×4000)',
        ];
    }

    /**
     * أسماء الحقول بالعربية (تُستخدم في رسائل افتراضية).
     */
    public function attributes(): array
    {
        return [
            'first_name'            => 'الاسم الأول',
            'last_name'             => 'الاسم الأخير',
            'email'                 => 'البريد الإلكتروني',
            'phone'                 => 'رقم الهاتف',
            'password'              => 'كلمة المرور',
            'password_confirmation' => 'تأكيد كلمة المرور',
            'user_type'             => 'نوع الحساب',
            'terms'                 => 'الموافقة على الشروط',
            'avatar'                => 'الصورة الشخصية',
        ];
    }

    /**
     * ❌ حُذفت failedValidation() الفارغة — كانت تسبب فشلاً صامتاً.
     *
     * إن أردت لاحقاً إرجاع JSON عند طلبات AJAX، استخدم هذا:
     */
    protected function failedValidation(Validator $validator): void
    {
        // افتراضياً: Laravel يعيد توجيه مع withErrors — سلوك مثالي للـ HTML.
        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'بيانات غير صحيحة',
                    'errors'  => $validator->errors(),
                ], 422)
            );
        }

        throw new ValidationException($validator);
    }
}