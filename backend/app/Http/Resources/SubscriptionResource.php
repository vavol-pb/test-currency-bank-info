<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_type' => $this->event_type,
            'banks' => $this->banks,
            'currencies' => $this->currencies,
            'rate_kind' => $this->rate_kind,
            'is_active' => (bool) $this->is_active,
            'email_notifications_enabled' => (bool) $this->email_notifications_enabled,
            'created_at' => $this->created_at ?? null,
        ];
    }
}
