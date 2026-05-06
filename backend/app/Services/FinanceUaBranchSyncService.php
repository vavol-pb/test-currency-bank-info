<?php

namespace App\Services;

use App\Repositories\BankSyncRepository;
use App\Repositories\DataSyncRunRepository;
use App\Repositories\ExchangeRateSyncRepository;
use Illuminate\Support\Facades\Http;

class FinanceUaBranchSyncService
{
    public function __construct(
        private readonly BankSyncRepository $banks,
        private readonly DataSyncRunRepository $syncRuns,
        private readonly ExchangeRateSyncRepository $exchangeRates,
    ) {}

    public function sync(): void
    {
        $sourceId = $this->exchangeRates->sourceId('finance_ua', 'Finance.ua API', 'https://finance.ua');
        $run = $this->syncRuns->start($sourceId, 'branches');

        try {
            $processed = 0;
            $created = 0;
            $updated = 0;

            foreach ($this->banks->activeTrackedBanks($this->trackedBankSlugs()) as $bank) {
                $payload = Http::timeout(30)
                    ->retry(2, 1000)
                    ->get(config('bank_apis.finance_ua.branches_url'), [
                        'slug' => $this->financeUaSlug($bank->slug),
                        'locale' => config('bank_apis.finance_ua.locale'),
                    ])
                    ->throw()
                    ->json();

                foreach ($this->listItems($payload) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $address = data_get($item, 'address') ?? data_get($item, 'fullAddress');
                    $latitude = data_get($item, 'latitude') ?? data_get($item, 'lat') ?? data_get($item, 'coordinates.lat');
                    $longitude = data_get($item, 'longitude') ?? data_get($item, 'lng') ?? data_get($item, 'lon') ?? data_get($item, 'coordinates.lng');

                    if ($address === null || ! is_numeric($latitude) || ! is_numeric($longitude)) {
                        continue;
                    }

                    $externalId = (string) (data_get($item, 'id') ?? data_get($item, 'external_id') ?? md5($bank->id.$address));
                    $exists = $this->banks->branchExists((int) $bank->id, $externalId);

                    $this->banks->upsertBranch((int) $bank->id, $externalId, [
                        'name' => data_get($item, 'branch_name') ?? data_get($item, 'name') ?? data_get($item, 'title') ?? 'Branch',
                        'address' => $address,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'phone' => data_get($item, 'phone'),
                        'is_active' => true,
                        'last_synced_at' => now(),
                    ]);

                    $processed++;
                    $exists ? $updated++ : $created++;
                }
            }

            $this->syncRuns->finish($run, 'success', $processed, $created, $updated);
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
        if (is_array($payload) && array_is_list($payload)) {
            return $this->flattenBranches($payload);
        }

        foreach (['data', 'items', 'branches', 'result'] as $key) {
            $items = data_get($payload, $key);

            if (is_array($items)) {
                return $this->flattenBranches(array_is_list($items) ? $items : array_values($items));
            }
        }

        return [];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    private function flattenBranches(array $items): array
    {
        $branches = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $nestedBranches = data_get($item, 'data');

            if (is_array($nestedBranches)) {
                foreach ($nestedBranches as $index => $branch) {
                    if (is_array($branch)) {
                        $branch['external_id'] ??= implode(':', array_filter([
                            data_get($item, 'id'),
                            data_get($item, 'slug'),
                            (string) $index,
                        ]));
                        $branches[] = $branch;
                    }
                }

                continue;
            }

            $branches[] = $item;
        }

        return $branches;
    }

    /**
     * @return array<int, string>
     */
    private function trackedBankSlugs(): array
    {
        return array_column(config('bank_apis.tracked_banks', []), 'slug');
    }

    private function financeUaSlug(string $slug): string
    {
        foreach (config('bank_apis.tracked_banks', []) as $bank) {
            if (($bank['slug'] ?? null) === $slug) {
                return $bank['finance_ua_slug'] ?? $slug;
            }
        }

        return $slug;
    }
}
