<?php

namespace App\Http\Requests\Delivery\Agent;

use App\Enums\Delivery\IncidentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportIncidentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'task_id'       => ['nullable', 'exists:delivery_tasks,id'],
            'incident_type' => ['required', Rule::enum(IncidentType::class)],
            'severity'      => ['required', 'in:low,medium,high,critical'],
            'description'   => ['required', 'string', 'min:10', 'max:2000'],
            'evidence'      => ['nullable', 'array'],
            'lat'           => ['nullable', 'numeric', 'between:-90,90'],
            'lng'           => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}