<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExchangeRateChartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'data' => ExchangeRateResource::collection($this->resource['data'])->resolve($request),
            'chart' => $this->resource['chart'],
        ];
    }
}
