<?php

namespace App\Http\Requests\Delivery\Agent;

use Illuminate\Foundation\Http\FormRequest;

class PostponeTaskRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'new_date' => ['required', 'date', 'after:now'],
            'reason'   => ['nullable', 'string', 'max:500'],
        ];
    }
}