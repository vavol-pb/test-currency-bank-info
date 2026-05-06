<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this->resource, 'id'),
            'slug' => data_get($this->resource, 'slug'),
            'name' => data_get($this->resource, 'name'),
            'description' => data_get($this->resource, 'description'),
            'logo_url' => data_get($this->resource, 'logo_url'),
            'rating' => data_get($this->resource, 'rating'),
            'phone' => data_get($this->resource, 'phone'),
            'email' => data_get($this->resource, 'email'),
            'legal_address' => data_get($this->resource, 'legal_address'),
            'website_url' => data_get($this->resource, 'website_url'),
            'is_active' => data_get($this->resource, 'is_active') === null ? null : (bool) data_get($this->resource, 'is_active'),
            'created_at' => data_get($this->resource, 'created_at'),
            'updated_at' => data_get($this->resource, 'updated_at'),
            'branches_count' => data_get($this->resource, 'branches_count'),
            'current_rates_count' => data_get($this->resource, 'current_rates_count'),
        ];
    }
}
