<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankBranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this->resource, 'id'),
            'name' => data_get($this->resource, 'name'),
            'address' => data_get($this->resource, 'address'),
            'latitude' => data_get($this->resource, 'latitude') === null ? null : (float) data_get($this->resource, 'latitude'),
            'longitude' => data_get($this->resource, 'longitude') === null ? null : (float) data_get($this->resource, 'longitude'),
            'phone' => data_get($this->resource, 'phone'),
            'last_synced_at' => data_get($this->resource, 'last_synced_at'),
            'distance_km' => data_get($this->resource, 'distance_km'),
            'bank_id' => data_get($this->resource, 'bank_id'),
            'bank_slug' => data_get($this->resource, 'bank_slug'),
            'bank_name' => data_get($this->resource, 'bank_name'),
            'bank_logo_url' => data_get($this->resource, 'bank_logo_url'),
        ];
    }
}
