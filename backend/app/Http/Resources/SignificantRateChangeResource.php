<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SignificantRateChangeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_id' => $this->source_id,
            'bank_id' => $this->bank_id,
            'currency_id' => $this->currency_id,
            'rate_kind' => $this->rate_kind,
            'direction' => $this->direction,
            'previous_rate' => $this->previous_rate,
            'current_rate' => $this->current_rate,
            'change_percent' => $this->change_percent,
            'threshold_percent' => $this->threshold_percent,
            'detected_at' => $this->detected_at,
            'currency_code' => $this->currency_code,
            'source_code' => $this->source_code,
            'bank_slug' => $this->bank_slug,
            'bank_name' => $this->bank_name,
            'delivery_id' => $this->delivery_id ?? null,
            'channel' => $this->channel ?? null,
            'delivery_status' => $this->delivery_status ?? null,
            'sent_at' => $this->sent_at ?? null,
        ];
    }
}
