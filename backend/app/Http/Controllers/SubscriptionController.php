<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateNotificationSettingsRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Http\Resources\NotificationSettingsResource;
use App\Http\Resources\SubscriptionOverviewResource;
use App\Http\Responses\ApiResponse;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(new SubscriptionOverviewResource($this->subscriptions->overview($request->user()->id)));
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $id = $this->subscriptions->create($request->user()->id, $request->validated());

        return ApiResponse::success(['id' => $id], 'Subscription created.', 201);
    }

    public function update(UpdateSubscriptionRequest $request, int $subscription): JsonResponse
    {
        $this->subscriptions->update($request->user()->id, $subscription, $request->validated());

        return ApiResponse::message('Subscription updated.');
    }

    public function destroy(Request $request, int $subscription): JsonResponse
    {
        $this->subscriptions->delete($request->user()->id, $subscription);

        return ApiResponse::message('Subscription deleted.');
    }

    public function updateSettings(UpdateNotificationSettingsRequest $request): JsonResponse
    {
        return ApiResponse::success([
            'settings' => NotificationSettingsResource::make(
                $this->subscriptions->updateSettings($request->user()->id, $request->validated()),
            ),
        ], 'Notification settings updated.');
    }
}
