<?php

namespace App\Http\Requests\Delivery\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRtoRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->isAdmin(); }

    public function rules(): array
    {
        return [
            'action'          => ['required', 'in:approve_refund,reject_refund,request_inspection'],
            'inspection_result' => ['nullable', 'in:intact,damaged,missing'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }
}