<?php

namespace App\Repositories;

use App\Models\NotificationDelivery;
use App\Models\SignificantRateChange;
use App\Models\User;
use App\Models\UserNotificationSetting;
use App\Models\UserRateSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SubscriptionRepository
{
    public function listForUser(int $userId): Collection
    {
        return UserRateSubscription::query()
            ->from('user_rate_subscriptions as subscriptions')
            ->select(
                'subscriptions.id',
                'subscriptions.event_type',
                'subscriptions.banks',
                'subscriptions.currencies',
                'subscriptions.rate_kind',
                'subscriptions.is_active',
                'subscriptions.email_notifications_enabled',
                'subscriptions.created_at',
            )
            ->where('subscriptions.user_id', $userId)
            ->orderByDesc('subscriptions.id')
            ->get()
            ->map(fn (object $subscription): object => $this->decodeSubscription($subscription));
    }

    public function create(int $userId, array $data): int
    {
        $subscription = UserRateSubscription::query()->create($this->subscriptionPayload([
            'user_id' => $userId,
            ...$data,
        ]));

        return (int) $subscription->id;
    }

    public function update(int $userId, int $subscriptionId, array $data): bool
    {
        $subscription = UserRateSubscription::query()
            ->where('id', $subscriptionId)
            ->where('user_id', $userId)
            ->first();

        if ($subscription === null) {
            return false;
        }

        $subscription->fill($this->subscriptionPayload($data, false));

        return $subscription->save();
    }

    public function delete(int $userId, int $subscriptionId): bool
    {
        return UserRateSubscription::query()
            ->where('id', $subscriptionId)
            ->where('user_id', $userId)
            ->delete() > 0;
    }

    public function significantChangesForUser(int $userId, int $limit = 50): Collection
    {
        $subscriptions = $this->activeSubscriptionsForUser($userId);

        if ($subscriptions->isEmpty()) {
            return collect();
        }

        return $this->significantChangesQuery()
            ->leftJoin('notification_deliveries as deliveries', function ($join) use ($userId): void {
                $join->on('deliveries.significant_rate_change_id', '=', 'changes.id')
                    ->where('deliveries.user_id', $userId);
            })
            ->addSelect(
                'deliveries.id as delivery_id',
                'deliveries.channel',
                'deliveries.status as delivery_status',
                'deliveries.sent_at',
            )
            ->orderByDesc('changes.detected_at')
            ->limit($limit * 5)
            ->get()
            ->filter(fn (object $change): bool => $subscriptions->contains(
                fn (object $subscription): bool => $this->subscriptionMatchesChange($subscription, $change)
            ))
            ->unique('id')
            ->take($limit)
            ->values();
    }

    public function matchingSubscriptionsForChange(object $change): Collection
    {
        return UserRateSubscription::query()
            ->from('user_rate_subscriptions as subscriptions')
            ->join('users', 'users.id', '=', 'subscriptions.user_id')
            ->leftJoin('user_notification_settings as settings', 'settings.user_id', '=', 'users.id')
            ->select(
                'subscriptions.id',
                'subscriptions.user_id',
                'subscriptions.event_type',
                'subscriptions.banks',
                'subscriptions.currencies',
                'subscriptions.rate_kind',
                'subscriptions.email_notifications_enabled as subscription_email_enabled',
                'users.email',
                DB::raw('COALESCE(settings.email_notifications_enabled, 1) as user_email_enabled'),
                DB::raw('COALESCE(settings.significant_changes_enabled, 1) as significant_changes_enabled'),
                DB::raw('COALESCE(settings.threshold_percent, 5) as threshold_percent'),
            )
            ->where('subscriptions.is_active', true)
            ->whereRaw('ABS(?) >= COALESCE(settings.threshold_percent, 5)', [$change->change_percent])
            ->get()
            ->map(fn (object $subscription): object => $this->decodeSubscription($subscription))
            ->filter(fn (object $subscription): bool => $this->subscriptionMatchesChange($subscription, $change))
            ->unique('user_id')
            ->values();
    }

    public function significantChange(int $changeId): ?object
    {
        return $this->significantChangesQuery()
            ->where('changes.id', $changeId)
            ->first();
    }

    private function activeSubscriptionsForUser(int $userId): Collection
    {
        return UserRateSubscription::query()
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->get()
            ->map(fn (object $subscription): object => $this->decodeSubscription($subscription));
    }

    private function significantChangesQuery()
    {
        return SignificantRateChange::query()
            ->from('significant_rate_changes as changes')
            ->join('currencies', 'currencies.id', '=', 'changes.currency_id')
            ->join('exchange_rate_sources as sources', 'sources.id', '=', 'changes.source_id')
            ->leftJoin('banks', 'banks.id', '=', 'changes.bank_id')
            ->select(
                'changes.id',
                'changes.source_id',
                'changes.bank_id',
                'changes.currency_id',
                'changes.rate_kind',
                'changes.direction',
                'changes.previous_rate',
                'changes.current_rate',
                'changes.change_percent',
                'changes.threshold_percent',
                'changes.detected_at',
                'currencies.code as currency_code',
                'sources.code as source_code',
                'banks.slug as bank_slug',
                'banks.name as bank_name',
            );
    }

    private function subscriptionMatchesChange(object $subscription, object $change): bool
    {
        if ($subscription->rate_kind !== null && $subscription->rate_kind !== $change->rate_kind) {
            return false;
        }

        $currencies = $subscription->currencies ?? [];

        if ($currencies !== [] && ! in_array(strtoupper($change->currency_code), $currencies, true)) {
            return false;
        }

        $banks = $subscription->banks ?? [];

        if ($banks !== [] && ! $this->bankTokensMatchChange($banks, $change)) {
            return false;
        }

        if ($subscription->event_type === 'bank_rate_change') {
            return $banks === [] || $this->bankTokensMatchChange($banks, $change);
        }

        return $currencies === [] || in_array(strtoupper($change->currency_code), $currencies, true);
    }

    private function bankTokensMatchChange(array $banks, object $change): bool
    {
        $tokens = array_map(fn (string $bank): string => strtolower($bank), $banks);

        return in_array(strtolower((string) $change->source_code), $tokens, true)
            || in_array(strtolower((string) $change->bank_slug), $tokens, true)
            || in_array((string) $change->bank_id, $tokens, true);
    }

    public function recordDelivery(int $userId, int $changeId, string $email, string $status, ?string $error = null): int
    {
        $delivery = NotificationDelivery::query()
            ->where('user_id', $userId)
            ->where('significant_rate_change_id', $changeId)
            ->first();

        $data = [
            'channel' => 'email',
            'status' => $status,
            'recipient_email' => $email,
            'error' => $error,
            'sent_at' => $status === 'sent' ? now() : null,
        ];

        if ($delivery !== null) {
            $delivery->fill($data);
            $delivery->save();

            return (int) $delivery->id;
        }

        return (int) NotificationDelivery::query()->create([
            'user_id' => $userId,
            'significant_rate_change_id' => $changeId,
            ...$data,
        ])->id;
    }

    public function markDeliverySent(int $deliveryId): void
    {
        NotificationDelivery::query()
            ->where('id', $deliveryId)
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ]);
    }

    public function markDeliveryFailed(int $deliveryId, string $error): void
    {
        NotificationDelivery::query()
            ->where('id', $deliveryId)
            ->update([
                'status' => 'failed',
                'error' => $error,
            ]);
    }

    public function notificationUser(int $userId): User
    {
        return User::query()->findOrFail($userId);
    }

    private function subscriptionPayload(array $data, bool $withDefaults = true): array
    {
        $payload = $data;

        if ($withDefaults) {
            $payload['event_type'] ??= 'currency_rate_change';
            $payload['banks'] ??= [];
            $payload['currencies'] ??= [];
            $payload['is_active'] ??= true;
            $payload['email_notifications_enabled'] ??= true;
        }

        foreach (['banks', 'currencies'] as $key) {
            if (array_key_exists($key, $payload)) {
                $payload[$key] = $this->normalizeTokens($payload[$key], $key === 'currencies');
            }
        }

        return $payload;
    }

    private function decodeSubscription(object $subscription): object
    {
        $subscription->event_type ??= 'currency_rate_change';
        $subscription->banks = $this->decodeTokens($subscription->banks ?? null);
        $subscription->currencies = $this->decodeTokens($subscription->currencies ?? null, true);

        return $subscription;
    }

    private function decodeTokens(mixed $value, bool $uppercase = false): array
    {
        $tokens = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($tokens)) {
            return [];
        }

        return $this->normalizeTokens($tokens, $uppercase);
    }

    private function normalizeTokens(array $tokens, bool $uppercase = false): array
    {
        return collect($tokens)
            ->map(fn ($token): string => trim((string) $token))
            ->filter()
            ->map(fn (string $token): string => $uppercase ? strtoupper($token) : strtolower($token))
            ->unique()
            ->values()
            ->all();
    }

    public function settings(int $userId): object
    {
        return UserNotificationSetting::query()->firstOrCreate(
            ['user_id' => $userId],
            [
                'email_notifications_enabled' => true,
                'significant_changes_enabled' => true,
                'threshold_percent' => 5,
            ],
        );
    }

    public function updateSettings(int $userId, array $data): object
    {
        UserNotificationSetting::query()->updateOrCreate(
            ['user_id' => $userId],
            $data,
        );

        return $this->settings($userId);
    }
}
