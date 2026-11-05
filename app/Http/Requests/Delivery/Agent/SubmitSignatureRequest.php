<?php

namespace App\Http\Requests\Delivery\Agent;

use Illuminate\Foundation\Http\FormRequest;

class SubmitSignatureRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'signature' => ['required', 'string', 'max:500000'], // ~500KB base64
            'lat'       => ['required', 'numeric', 'between:-90,90'],
            'lng'       => ['required', 'numeric', 'between:-180,180'],
            'accuracy'  => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }
}