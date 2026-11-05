<?php

namespace App\Http\Requests\Delivery\Agent;

use Illuminate\Foundation\Http\FormRequest;

class AcceptTaskRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}