<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NearestBranchesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'data' => BankBranchResource::collection($this->resource['data'])->resolve($request),
            'map' => $this->resource['map'],
        ];
    }

    public function meta(): array
    {
        return $this->resource['meta'];
    }
}
