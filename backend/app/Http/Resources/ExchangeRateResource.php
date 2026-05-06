<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExchangeRateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this->resource, 'id'),
            'bank_id' => data_get($this->resource, 'bank_id'),
            'rate_type' => data_get($this->resource, 'rate_type'),
            'buy_rate' => $this->rate('buy_rate'),
            'sell_rate' => $this->rate('sell_rate'),
            'official_rate' => $this->rate('official_rate'),
            'mid_rate' => $this->rate('mid_rate'),
            'average_buy_rate' => $this->rate('average_buy_rate'),
            'average_sell_rate' => $this->rate('average_sell_rate'),
            'average_official_rate' => $this->rate('average_official_rate'),
            'average_mid_rate' => $this->rate('average_mid_rate'),
            'min_mid_rate' => $this->rate('min_mid_rate'),
            'max_mid_rate' => $this->rate('max_mid_rate'),
            'banks_count' => data_get($this->resource, 'banks_count'),
            'period' => data_get($this->resource, 'period'),
            'effective_at' => data_get($this->resource, 'effective_at'),
            'fetched_at' => data_get($this->resource, 'fetched_at'),
            'latest_effective_at' => data_get($this->resource, 'latest_effective_at'),
            'currency_code' => data_get($this->resource, 'currency_code'),
            'source_code' => data_get($this->resource, 'source_code'),
            'bank_slug' => data_get($this->resource, 'bank_slug'),
            'bank_name' => data_get($this->resource, 'bank_name'),
        ];
    }

    private function rate(string $key): ?float
    {
        $value = data_get($this->resource, $key);

        return is_numeric($value) ? round((float) $value, 2) : null;
    }
}
