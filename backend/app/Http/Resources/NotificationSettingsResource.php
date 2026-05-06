<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id ?? null,
            'email_notifications_enabled' => (bool) $this->email_notifications_enabled,
            'significant_changes_enabled' => (bool) $this->significant_changes_enabled,
            'threshold_percent' => $this->threshold_percent,
            'created_at' => $this->created_at ?? null,
            'updated_at' => $this->updated_at ?? null,
        ];
    }
}
