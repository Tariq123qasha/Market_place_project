<?php

namespace App\Http\Requests\Delivery\Agent;

use App\Enums\Delivery\AttemptResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAttemptRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'result'           => ['required', Rule::enum(AttemptResult::class)],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'photo'            => ['nullable', 'image', 'max:5120'],
            'lat'              => ['required', 'numeric', 'between:-90,90'],
            'lng'              => ['required', 'numeric', 'between:-180,180'],
            'next_attempt_at'  => ['nullable', 'date', 'after:now'],
            'reschedule_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}