<?php

namespace App\Repositories;

use App\Models\Bank;
use App\Models\Currency;
use App\Models\ExchangeRateSnapshot;
use App\Models\ExchangeRateSource;
use App\Models\SignificantRateChange;
use Illuminate\Support\Carbon;

class ExchangeRateSyncRepository
{
    public function sourceId(string $code, string $name, ?string $baseUrl = null): int
    {
        return (int) ExchangeRateSource::query()
            ->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'base_url' => $baseUrl, 'is_active' => true],
            )
            ->getKey();
    }

    public function currencyId(string $code, ?string $name = null, bool $isActive = true): int
    {
        $values = ['is_active' => $isActive];

        if ($name !== null) {
            $values['name'] = $name;
        }

        return (int) Currency::query()
            ->updateOrCreate(['code' => strtoupper($code)], $values)
            ->getKey();
    }

    public function bankId(string $slug, string $name): int
    {
        return (int) Bank::query()
            ->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true],
            )
            ->getKey();
    }

    public function officialSnapshotExists(int $sourceId, int $currencyId, Carbon $effectiveAt): bool
    {
        return ExchangeRateSnapshot::query()
            ->where('source_id', $sourceId)
            ->where('currency_id', $currencyId)
            ->where('rate_type', 'nbu_official')
            ->where('effective_at', $effectiveAt)
            ->exists();
    }

    public function createSnapshot(array $attributes): ExchangeRateSnapshot
    {
        return ExchangeRateSnapshot::query()->create($attributes);
    }

    public function previousRate(
        int $snapshotId,
        int $sourceId,
        int $currencyId,
        string $rateType,
        string $rateColumn,
        ?int $bankId = null,
    ): ?float {
        $rate = ExchangeRateSnapshot::query()
            ->where('source_id', $sourceId)
            ->where('currency_id', $currencyId)
            ->where('rate_type', $rateType)
            ->when($bankId === null, fn ($query) => $query->whereNull('bank_id'), fn ($query) => $query->where('bank_id', $bankId))
            ->where('id', '<', $snapshotId)
            ->whereNotNull($rateColumn)
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->value($rateColumn);

        return $rate === null ? null : (float) $rate;
    }

    public function createSignificantChange(array $attributes): SignificantRateChange
    {
        return SignificantRateChange::query()->create($attributes);
    }
}
