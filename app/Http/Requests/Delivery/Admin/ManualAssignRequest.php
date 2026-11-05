<?php

namespace App\Http\Requests\Delivery\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ManualAssignRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->isAdmin(); }

    public function rules(): array
    {
        return [
            'agent_id' => ['required', 'exists:delivery_agents,id'],
            'notes'    => ['nullable', 'string', 'max:500'],
        ];
    }
}