<?php
// app/Http/Resources/PaymentGatewayResource.php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentGatewayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'display_name' => $this->display_name,
            'description' => $this->description,
            'logo_url' => $this->logo_url,
            'is_active' => $this->is_active,
            'is_sandbox' => $this->is_sandbox,
            'supported_currencies' => $this->supported_currencies,
            'supported_countries' => $this->supported_countries,
            'percentage_fee' => $this->percentage_fee,
            'fixed_fee' => $this->fixed_fee,
            'fee_applied_to' => $this->fee_applied_to,
            'position' => $this->position,
            'health_status' => $this->health_status,
            'created_at' => $this->created_at,
        ];
    }
}