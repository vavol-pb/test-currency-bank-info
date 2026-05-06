<?php

namespace App\Services;

use App\Notifications\RateChangeNotification;
use App\Repositories\SubscriptionRepository;

class RateChangeNotificationService
{
    public function __construct(private readonly SubscriptionRepository $subscriptions) {}

    public function notifySubscribers(int $changeId): void
    {
        $change = $this->subscriptions->significantChange($changeId);

        if ($change === null) {
            return;
        }

        foreach ($this->subscriptions->matchingSubscriptionsForChange($change) as $subscription) {
            if (! (bool) $subscription->significant_changes_enabled) {
                $this->subscriptions->recordDelivery(
                    userId: (int) $subscription->user_id,
                    changeId: $changeId,
                    email: $subscription->email,
                    status: 'skipped',
                    error: 'Significant change notifications are disabled.',
                );

                continue;
            }

            if (! (bool) $subscription->user_email_enabled || ! (bool) $subscription->subscription_email_enabled) {
                $this->subscriptions->recordDelivery(
                    userId: (int) $subscription->user_id,
                    changeId: $changeId,
                    email: $subscription->email,
                    status: 'skipped',
                    error: 'Email notifications are disabled.',
                );

                continue;
            }

            $deliveryId = $this->subscriptions->recordDelivery(
                userId: (int) $subscription->user_id,
                changeId: $changeId,
                email: $subscription->email,
                status: 'pending',
            );

            try {
                $this->subscriptions
                    ->notificationUser((int) $subscription->user_id)
                    ->notify(new RateChangeNotification($change));

                $this->subscriptions->markDeliverySent($deliveryId);
            } catch (\Throwable $exception) {
                $this->subscriptions->markDeliveryFailed($deliveryId, $exception->getMessage());
            }
        }
    }
}
