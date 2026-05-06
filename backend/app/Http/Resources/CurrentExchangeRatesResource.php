<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrentExchangeRatesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'data' => CurrentRateGroupResource::collection($this->resource['data'])->resolve($request),
        ];
    }
}
