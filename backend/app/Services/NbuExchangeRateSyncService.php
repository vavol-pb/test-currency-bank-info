<?php

namespace App\Services;

use App\Events\SignificantRateChanged;
use App\Repositories\DataSyncRunRepository;
use App\Repositories\ExchangeRateSyncRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class NbuExchangeRateSyncService
{
    public function __construct(
        private readonly DataSyncRunRepository $syncRuns,
        private readonly ExchangeRateSyncRepository $exchangeRates,
    ) {}

    public function sync(?string $date = null, bool $recordSignificantChanges = true): void
    {
        $sourceId = $this->exchangeRates->sourceId('nbu', 'National Bank of Ukraine API', 'https://bank.gov.ua');
        $run = $this->syncRuns->start($sourceId, $date === null ? 'exchange_rates' : 'exchange_rates_history');

        try {
            $response = Http::timeout(20)
                ->retry(2, 1000)
                ->get(config('bank_apis.nbu.exchange_rates_url'), $this->queryParams($date))
                ->throw()
                ->json();

            $items = $this->listItems($response);
            $baseCurrencyId = $this->exchangeRates->currencyId('UAH', 'Ukrainian Hryvnia', false);
            $wantedCurrencies = collect(config('bank_apis.currencies'))->flip();
            $processed = 0;
            $created = 0;

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $code = strtoupper((string) ($item['cc'] ?? ''));

                if (! $wantedCurrencies->has($code)) {
                    continue;
                }

                $currencyId = $this->exchangeRates->currencyId($code, $item['txt'] ?? null);
                $effectiveAt = Carbon::createFromFormat('d.m.Y', $item['exchangedate'])->startOfDay();

                if (! $this->exchangeRates->officialSnapshotExists($sourceId, $currencyId, $effectiveAt)) {
                    $snapshot = $this->exchangeRates->createSnapshot([
                        'source_id' => $sourceId,
                        'bank_id' => null,
                        'currency_id' => $currencyId,
                        'base_currency_id' => $baseCurrencyId,
                        'rate_type' => 'nbu_official',
                        'buy_rate' => null,
                        'sell_rate' => null,
                        'official_rate' => $item['rate'] ?? null,
                        'mid_rate' => $item['rate'] ?? null,
                        'effective_at' => $effectiveAt,
                        'fetched_at' => now(),
                        'raw_payload' => $item,
                    ]);

                    if ($recordSignificantChanges) {
                        $this->recordSignificantChange((int) $snapshot->id, $sourceId, $currencyId, $baseCurrencyId, (float) ($item['rate'] ?? 0));
                    }

                    $created++;
                }

                $processed++;
            }

            $this->syncRuns->finish($run, 'success', $processed, $created, 0);
        } catch (\Throwable $exception) {
            $this->syncRuns->finish($run, 'failed', 0, 0, 0, $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function listItems(mixed $payload): array
    {
        if (! is_array($payload)) {
            throw new \RuntimeException('NBU API response is not valid JSON.');
        }

        if (array_is_list($payload)) {
            return $payload;
        }

        foreach (['data', 'items', 'rates', 'result'] as $key) {
            $items = data_get($payload, $key);

            if (is_array($items)) {
                return array_is_list($items) ? $items : array_values($items);
            }
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function queryParams(?string $date): array
    {
        if ($date === null) {
            return [];
        }

        return [
            'date' => Carbon::parse($date)->format('Ymd'),
            'json' => '',
        ];
    }

    private function recordSignificantChange(int $snapshotId, int $sourceId, int $currencyId, int $baseCurrencyId, float $currentRate): void
    {
        if ($currentRate <= 0) {
            return;
        }

        $previousRate = $this->exchangeRates->previousRate(
            $snapshotId,
            $sourceId,
            $currencyId,
            'nbu_official',
            'official_rate',
        );

        if ($previousRate === null || $previousRate <= 0) {
            return;
        }

        $changePercent = round((($currentRate - $previousRate) / $previousRate) * 100, 4);
        $thresholdPercent = 5.0;

        if (abs($changePercent) < $thresholdPercent) {
            return;
        }

        $change = $this->exchangeRates->createSignificantChange([
            'snapshot_id' => $snapshotId,
            'source_id' => $sourceId,
            'bank_id' => null,
            'currency_id' => $currencyId,
            'base_currency_id' => $baseCurrencyId,
            'rate_kind' => 'official',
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
