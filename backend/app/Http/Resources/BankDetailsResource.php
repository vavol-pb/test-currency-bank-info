<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankDetailsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'bank' => BankResource::make($this->resource['bank'])->resolve($request),
            'current_rates' => ExchangeRateResource::collection($this->resource['current_rates'])->resolve($request),
            'branches' => BankBranchResource::collection($this->resource['branches'])->resolve($request),
        ];
    }
}
