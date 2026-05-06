<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrentRateGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'currency_code' => $this->resource['currency_code'],
            'rates' => ExchangeRateResource::collection($this->resource['rates'])->resolve($request),
        ];
    }
}
