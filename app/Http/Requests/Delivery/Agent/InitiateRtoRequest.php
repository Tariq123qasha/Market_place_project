<?php

namespace App\Http\Requests\Delivery\Agent;

use App\Enums\Delivery\RtoReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiateRtoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'reason'      => ['required', Rule::enum(RtoReason::class)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}