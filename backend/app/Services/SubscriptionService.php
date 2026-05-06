<?php

namespace App\Services;

use App\Repositories\SubscriptionRepository;

class SubscriptionService
{
    public function __construct(private readonly SubscriptionRepository $subscriptions) {}

    public function overview(int $userId): array
    {
        return [
            'settings' => $this->subscriptions->settings($userId),
            'subscriptions' => $this->subscriptions->listForUser($userId),
            'rate_change_events' => $this->subscriptions->significantChangesForUser($userId),
        ];
    }

    public function create(int $userId, array $data): int
    {
        return $this->subscriptions->create($userId, $data);
    }

    public function update(int $userId, int $subscriptionId, array $data): void
    {
        abort_if(! $this->subscriptions->update($userId, $subscriptionId, $data), 404, 'Subscription not found.');
    }

    public function delete(int $userId, int $subscriptionId): void
    {
        abort_if(! $this->subscriptions->delete($userId, $subscriptionId), 404, 'Subscription not found.');
    }

    public function updateSettings(int $userId, array $data): object
    {
        return $this->subscriptions->updateSettings($userId, $data);
    }
}
