<?php

namespace App\Services;

use App\Events\SignificantRateChanged;
use App\Repositories\DataSyncRunRepository;
use App\Repositories\ExchangeRateSyncRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MinfinBankExchangeRateSyncService
{
    public function __construct(
        private readonly DataSyncRunRepository $syncRuns,
        private readonly ExchangeRateSyncRepository $exchangeRates,
    ) {}

    public function sync(): void
    {
        $sourceId = $this->exchangeRates->sourceId('minfin', 'MinFin API', 'https://minfin.com.ua');
        $run = $this->syncRuns->start($sourceId, 'exchange_rates');

        try {
            $baseCurrencyId = $this->exchangeRates->currencyId('UAH', null, false);
            $processed = 0;
            $created = 0;

            foreach (config('bank_apis.currencies') as $currencyCode) {
                $url = str_replace('{currency_code}', strtolower($currencyCode), config('bank_apis.minfin.bank_rates_url'));
                $payload = Http::timeout(20)
                    ->retry(2, 1000)
                    ->get($url, ['locale' => config('bank_apis.minfin.locale')])
                    ->throw()
                    ->json();

                $currencyId = $this->exchangeRates->currencyId($currencyCode);

                foreach ($this->listItems($payload) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $bankId = $this->bankId($item);
                    $buyRate = $this->decimal($item, ['cash.bid', 'buy', 'bid', 'rateBuy', 'buyRate', 'purchase']);
                    $sellRate = $this->decimal($item, ['cash.ask', 'sell', 'ask', 'rateSell', 'sellRate', 'sale']);

                    if ($bankId === null || ($buyRate === null && $sellRate === null)) {
                        continue;
                    }

                    $snapshot = $this->exchangeRates->createSnapshot([
                        'source_id' => $sourceId,
                        'bank_id' => $bankId,
                        'currency_id' => $currencyId,
                        'base_currency_id' => $baseCurrencyId,
                        'rate_type' => 'bank_cash',
                        'buy_rate' => $buyRate,
                        'sell_rate' => $sellRate,
                        'official_rate' => null,
                        'mid_rate' => $this->midRate($buyRate, $sellRate),
                        'effective_at' => $this->effectiveAt($item, 'cash.date'),
                        'fetched_at' => now(),
                        'raw_payload' => $item,
                    ]);

                    $this->recordSignificantChanges((int) $snapshot->id, $sourceId, $bankId, $currencyId, $baseCurrencyId, $buyRate, $sellRate);

                    $processed++;
                    $created++;
                }
            }

            $this->syncRuns->finish($run, 'success', $processed, $created, 0);
        } catch (\Throwable $exception) {
            $this->syncRuns->finish($run, 'failed', 0, 0, 0, $exception->getMessage());

            throw $exception;
        }
    }

    private function bankId(array $item): ?int
    {
        $name = data_get($item, 'bank.name')
            ?? data_get($item, 'organization.name')
            ?? data_get($item, 'name_uk')
            ?? data_get($item, 'name_ru')
            ?? data_get($item, 'name')
            ?? data_get($item, 'title');

        if ($name === null) {
            return null;
        }

        $slug = data_get($item, 'bank.slug')
            ?? data_get($item, 'organization.slug')
            ?? data_get($item, 'slug')
            ?? Str::slug($name);
        $slug = $this->trackedBankSlug($slug, $name);

        return $slug === null ? null : $this->exchangeRates->bankId($slug, $name);
    }

    private function trackedBankSlug(string $slug, string $name): ?string
    {
        $candidates = collect([$slug, Str::slug($name)])
            ->map(fn (string $value): string => Str::slug($value))
            ->all();

        foreach (config('bank_apis.tracked_banks', []) as $bank) {
            $aliases = collect($bank['aliases'] ?? [])
                ->push($bank['slug'])
                ->map(fn (string $value): string => Str::slug($value))
                ->all();

            if (array_intersect($candidates, $aliases) !== []) {
                return $bank['slug'];
            }
        }

        return null;
    }

    /**
     * @return array<int, mixed>
     */
    private function listItems(mixed $payload): array
    {
        if (is_array($payload) && array_is_list($payload)) {
            return $payload;
        }

        foreach (['data', 'items', 'rates', 'banks', 'result'] as $key) {
            $items = data_get($payload, $key);

            if (is_array($items)) {
                return array_is_list($items) ? $items : array_values($items);
            }
        }

        return [];
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function decimal(array $item, array $keys): ?float
    {
        foreach ($keys as $key) {
            $value = data_get($item, $key);

            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    private function midRate(?float $buyRate, ?float $sellRate): ?float
    {
        if ($buyRate !== null && $sellRate !== null) {
            return round(($buyRate + $sellRate) / 2, 6);
        }

        return $buyRate ?? $sellRate;
    }

    private function recordSignificantChanges(
        int $snapshotId,
        int $sourceId,
        ?int $bankId,
        int $currencyId,
        int $baseCurrencyId,
        ?float $buyRate,
        ?float $sellRate,
    ): void {
        foreach (['buy' => $buyRate, 'sell' => $sellRate] as $rateKind => $currentRate) {
            if ($currentRate === null || $currentRate <= 0) {
                continue;
            }

            $previousRate = $this->exchangeRates->previousRate(
                $snapshotId,
                $sourceId,
                $currencyId,
                'bank_cash',
                $rateKind === 'buy' ? 'buy_rate' : 'sell_rate',
                $bankId,
            );

            if ($previousRate === null || $previousRate <= 0) {
                continue;
            }

            $changePercent = round((($currentRate - $previousRate) / $previousRate) * 100, 4);
            $thresholdPercent = 5.0;

            if (abs($changePercent) < $thresholdPercent) {
                continue;
            }

            $change = $this->exchangeRates->createSignificantChange([
                'snapshot_id' => $snapshotId,
                'source_id' => $sourceId,
                'bank_id' => $bankId,
                'currency_id' => $currencyId,
                'base_currency_id' => $baseCurrencyId,
                'rate_kind' => $rateKind,
                'direction' => $changePercent > 0 ? 'up' : 'down',
                'previous_rate' => $previousRate,
                'current_rate' => $currentRate,
                'change_percent' => $changePercent,
                'threshold_percent' => $thresholdPercent,
                'period_ended_at' => now(),
                'detected_at' => now(),
            ]);

            event(new SignificantRateChanged((int) $change->id));
        }
    }

    private function effectiveAt(array $item, ?string $preferredKey = null): Carbon
    {
        $value = $preferredKey ? data_get($item, $preferredKey) : null;
        $value ??= data_get($item, 'updated_at')
            ?? data_get($item, 'updatedAt')
            ?? data_get($item, 'date')
            ?? data_get($item, 'time');

        return $value ? Carbon::parse($value) : now();
    }
}
