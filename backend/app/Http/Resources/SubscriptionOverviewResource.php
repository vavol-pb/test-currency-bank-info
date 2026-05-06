<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionOverviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'settings' => NotificationSettingsResource::make($this->resource['settings'])->resolve($request),
            'subscriptions' => SubscriptionResource::collection($this->resource['subscriptions'])->resolve($request),
            'rate_change_events' => SignificantRateChangeResource::collection($this->resource['rate_change_events'])->resolve($request),
        ];
    }
}
