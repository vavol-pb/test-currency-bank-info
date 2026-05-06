<?php

namespace App\Repositories;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\ExchangeRateSnapshot;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BankRepository
{
    public function __construct(private readonly CurrencyRepository $currencies)
    {
    }

    public function paginateActive(?string $search, int $perPage): LengthAwarePaginator
    {
        return Bank::query()
            ->select(
                'banks.id',
                'banks.slug',
                'banks.name',
                'banks.logo_url',
                'banks.rating',
                'banks.phone',
                'banks.email',
                'banks.website_url',
            )
            ->selectSub($this->branchesCountQuery(), 'branches_count')
            ->selectSub($this->currentRatesCountQuery(), 'current_rates_count')
            ->where('is_active', true)
            ->when($search, fn ($query, string $value) => $query->where('name', 'like', '%'.$value.'%'))
            ->orderByDesc('current_rates_count')
            ->orderByDesc('branches_count')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findActive(string $bank): ?object
    {
        return Bank::query()
            ->where('is_active', true)
            ->where(function ($query) use ($bank): void {
                $query->where('slug', $bank);

                if (ctype_digit($bank)) {
                    $query->orWhere('id', (int) $bank);
                }
            })
            ->first();
    }

    public function branches(int $bankId): Collection
    {
        return BankBranch::query()
            ->select('id', 'name', 'address', 'latitude', 'longitude', 'phone', 'last_synced_at')
            ->where('bank_id', $bankId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function currentRates(int $bankId): Collection
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->join('exchange_rate_sources as sources', 'sources.id', '=', 'rates.source_id')
            ->select(
                'rates.id',
                'rates.rate_type',
                'rates.buy_rate',
                'rates.sell_rate',
                'rates.mid_rate',
                'rates.effective_at',
                'rates.fetched_at',
                'currencies.code as currency_code',
                'sources.code as source_code',
            )
            ->where('rates.bank_id', $bankId)
            ->where('rates.rate_type', 'bank_cash')
            ->whereIn('currencies.code', $this->currencies->supportedCodes())
            ->orderByDesc('rates.effective_at')
            ->orderByDesc('rates.id')
            ->get()
            ->unique('currency_code')
            ->values();
    }

    private function branchesCountQuery(): Builder
    {
        return BankBranch::query()
            ->selectRaw('COUNT(*)')
            ->whereColumn('bank_branches.bank_id', 'banks.id')
            ->where('bank_branches.is_active', true);
    }

    private function currentRatesCountQuery(): Builder
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->selectRaw('COUNT(DISTINCT currencies.code)')
            ->whereColumn('rates.bank_id', 'banks.id')
            ->where('rates.rate_type', 'bank_cash')
            ->whereIn('currencies.code', $this->currencies->supportedCodes());
    }
}
