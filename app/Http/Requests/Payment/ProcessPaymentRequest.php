<?php
// app/Http/Requests/Payment/ProcessPaymentRequest.php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isCustomer();
    }

    public function rules(): array
    {
        $rules = [
            'payment_method' => ['required', 'in:cash_on_delivery,card,wallet'],
        ];

        // إذا كانت الطريقة بطاقة، أضف قواعد البطاقة
        if ($this->input('payment_method') === 'card') {
            $rules = array_merge($rules, [
                'card_holder_name' => ['required', 'string', 'max:150'],
                'card_number' => ['required', 'string', 'size:16'],
                'expiry_month' => ['required', 'string', 'size:2'],
                'expiry_year' => ['required', 'string', 'size:2'],
                'cvc' => ['required', 'string', 'size:3'],
            ]);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'card_holder_name.required' => 'اسم حامل البطاقة مطلوب',
            'card_number.required' => 'رقم البطاقة مطلوب',
            'card_number.size' => 'رقم البطاقة يجب أن يكون 16 رقماً',
            'expiry_month.required' => 'شهر الانتهاء مطلوب',
            'expiry_year.required' => 'سنة الانتهاء مطلوبة',
            'cvc.required' => 'رمز الأمان مطلوب',
            'cvc.size' => 'رمز الأمان يجب أن يكون 3 أرقام',
        ];
    }
}