<?php

namespace App\Repositories;

use App\Models\ExchangeRateSnapshot;
use App\Models\SignificantRateChange;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExchangeRateRepository
{
    public function __construct(private readonly CurrencyRepository $currencies) {}

    public function latest(array $filters): Collection
    {
        return $this->applyFilters($this->baseRatesQuery(), $filters)
            ->orderByDesc('rates.effective_at')
            ->orderByDesc('rates.id')
            ->get()
            ->unique(fn ($rate): string => implode(':', [$rate->source_code, $rate->bank_id ?? 'nbu', $rate->currency_code, $rate->rate_type]))
            ->values();
    }

    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->applyFilters($this->baseRatesQuery(), $filters)
            ->orderByDesc('rates.effective_at')
            ->orderByDesc('rates.id')
            ->paginate($perPage);
    }

    public function latestNbuRates(?string $currency = null): Collection
    {
        return $this->baseRatesQuery()
            ->where('rates.rate_type', 'nbu_official')
            ->when($currency, fn ($query, string $code) => $query->where('currencies.code', strtoupper($code)))
            ->orderByDesc('rates.effective_at')
            ->orderByDesc('rates.id')
            ->get()
            ->unique('currency_code')
            ->values();
    }

    public function bankAverages(?string $currency = null): Collection
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->select(
                'currencies.code as currency_code',
                DB::raw('AVG(rates.buy_rate) as average_buy_rate'),
                DB::raw('AVG(rates.sell_rate) as average_sell_rate'),
                DB::raw('AVG(rates.mid_rate) as average_mid_rate'),
                DB::raw('COUNT(*) as samples_count'),
                DB::raw('MAX(rates.effective_at) as latest_effective_at'),
            )
            ->where('rates.rate_type', 'bank_cash')
            ->whereIn('currencies.code', $this->currencies->supportedCodes())
            ->when($currency, fn ($query, string $code) => $query->where('currencies.code', strtoupper($code)))
            ->whereIn('rates.id', $this->latestBankRateIds())
            ->groupBy('currencies.code')
            ->orderBy('currencies.code')
            ->get();
    }

    public function chart(array $filters): Collection
    {
        $query = ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->select(
                DB::raw('DATE(rates.effective_at) as period'),
                'currencies.code as currency_code',
                DB::raw('NULL as bank_slug'),
                DB::raw('NULL as bank_name'),
                DB::raw(($filters['source'] ?? 'average') === 'nbu' ? "'nbu' as source_code" : "'average' as source_code"),
                DB::raw(($filters['source'] ?? 'average') === 'nbu' ? "'nbu_official' as rate_type" : "'bank_average' as rate_type"),
                DB::raw('AVG(rates.buy_rate) as average_buy_rate'),
                DB::raw('AVG(rates.sell_rate) as average_sell_rate'),
                DB::raw('AVG(rates.official_rate) as average_official_rate'),
                DB::raw('AVG(rates.mid_rate) as average_mid_rate'),
                DB::raw('MIN(rates.mid_rate) as min_mid_rate'),
                DB::raw('MAX(rates.mid_rate) as max_mid_rate'),
                DB::raw('COUNT(*) as samples_count'),
            )
            ->whereIn('currencies.code', $this->currencies->supportedCodes())
            ->whereBetween('rates.effective_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->when($filters['currency'] ?? null, fn (Builder $query, array $currencies) => $this->whereCurrencies($query, $currencies))
            ->groupBy('period', 'currencies.code')
            ->orderBy('period')
            ->orderBy('currencies.code');

        if (($filters['source'] ?? 'average') === 'nbu') {
            $query->join('exchange_rate_sources as sources', 'sources.id', '=', 'rates.source_id')
                ->where('sources.code', 'nbu')
                ->where('rates.rate_type', 'nbu_official');
        } else {
            $query->where('rates.rate_type', 'bank_cash');
        }

        return $query->get();
    }

    public function current(array $filters): Collection
    {
        return $this->baseRatesQuery()
            ->where('rates.rate_type', 'bank_cash')
            ->whereNotNull('rates.bank_id')
            ->whereIn('rates.id', $this->latestBankRateIds())
            ->when($filters['currency'] ?? null, fn (Builder $query, array $currencies) => $this->whereCurrencies($query, $currencies))
            ->when($filters['bank'] ?? null, fn (Builder $query, array $banks) => $this->whereBanks($query, $banks))
            ->orderBy('currencies.code')
            ->orderBy('banks.name')
            ->get();
    }

    public function statistics(array $filters): Collection
    {
        return $this->applyFilters($this->statisticsQuery(), $filters)
            ->whereBetween('rates.effective_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->groupBy('period', 'currencies.code', 'banks.slug', 'banks.name', 'sources.code', 'rates.rate_type')
            ->orderBy('period')
            ->get();
    }

    public function significantChanges(array $filters, int $perPage): LengthAwarePaginator
    {
        return SignificantRateChange::query()
            ->from('significant_rate_changes as changes')
            ->join('currencies', 'currencies.id', '=', 'changes.currency_id')
            ->join('exchange_rate_sources as sources', 'sources.id', '=', 'changes.source_id')
            ->leftJoin('banks', 'banks.id', '=', 'changes.bank_id')
            ->select(
                'changes.*',
                'currencies.code as currency_code',
                'sources.code as source_code',
                'banks.slug as bank_slug',
                'banks.name as bank_name',
            )
            ->whereIn('currencies.code', $this->currencies->supportedCodes())
            ->whereBetween('changes.detected_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->when($filters['currency'] ?? null, fn ($query, string $currency) => $query->where('currencies.code', strtoupper($currency)))
            ->when($filters['bank'] ?? null, fn ($query, string $bank) => $this->whereBank($query, $bank))
            ->orderByDesc('changes.detected_at')
            ->paginate($perPage);
    }

    private function baseRatesQuery(): Builder
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->join('exchange_rate_sources as sources', 'sources.id', '=', 'rates.source_id')
            ->leftJoin('banks', 'banks.id', '=', 'rates.bank_id')
            ->select(
                'rates.id',
                'rates.bank_id',
                'rates.rate_type',
                'rates.buy_rate',
                'rates.sell_rate',
                'rates.official_rate',
                'rates.mid_rate',
                'rates.effective_at',
                'rates.fetched_at',
                'currencies.code as currency_code',
                'sources.code as source_code',
                'banks.slug as bank_slug',
                'banks.name as bank_name',
            )
            ->whereIn('currencies.code', $this->currencies->supportedCodes());
    }

    private function statisticsQuery(): Builder
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as rates')
            ->join('currencies', 'currencies.id', '=', 'rates.currency_id')
            ->join('exchange_rate_sources as sources', 'sources.id', '=', 'rates.source_id')
            ->leftJoin('banks', 'banks.id', '=', 'rates.bank_id')
            ->select(
                DB::raw('DATE(rates.effective_at) as period'),
                'currencies.code as currency_code',
                'banks.slug as bank_slug',
                'banks.name as bank_name',
                'sources.code as source_code',
                'rates.rate_type',
                DB::raw('AVG(rates.buy_rate) as average_buy_rate'),
                DB::raw('AVG(rates.sell_rate) as average_sell_rate'),
                DB::raw('AVG(rates.official_rate) as average_official_rate'),
                DB::raw('AVG(rates.mid_rate) as average_mid_rate'),
                DB::raw('MIN(rates.mid_rate) as min_mid_rate'),
                DB::raw('MAX(rates.mid_rate) as max_mid_rate'),
                DB::raw('COUNT(*) as samples_count'),
            )
            ->whereIn('currencies.code', $this->currencies->supportedCodes());
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['bank'] ?? null, fn ($query, string|array $bank) => is_array($bank) ? $this->whereBanks($query, $bank) : $this->whereBank($query, $bank))
            ->when($filters['currency'] ?? null, fn ($query, string|array $currency) => is_array($currency) ? $this->whereCurrencies($query, $currency) : $query->where('currencies.code', strtoupper($currency)))
            ->when($filters['source'] ?? null, fn ($query, string $source) => $query->where('sources.code', $source))
            ->when($filters['rate_type'] ?? null, fn ($query, string $rateType) => $query->where('rates.rate_type', $rateType));
    }

    private function whereBanks(Builder $query, array $banks): void
    {
        $query->where(function (Builder $query) use ($banks): void {
            foreach ($banks as $bank) {
                $query->orWhere(function (Builder $query) use ($bank): void {
                    $this->whereBank($query, $bank);
                });
            }
        });
    }

    private function whereBank(Builder $query, string $bank): void
    {
        $query->where(function ($query) use ($bank): void {
            $query->where('banks.slug', $bank);

            if (ctype_digit($bank)) {
                $query->orWhere('banks.id', (int) $bank);
            }
        });
    }

    private function whereCurrencies(Builder $query, array $currencies): void
    {
        $query->whereIn('currencies.code', array_map('strtoupper', $currencies));
    }

    private function latestBankRateIds(): Builder
    {
        return ExchangeRateSnapshot::query()
            ->from('exchange_rate_snapshots as latest')
            ->selectRaw('MAX(latest.id)')
            ->where('latest.rate_type', 'bank_cash')
            ->whereNotNull('latest.bank_id')
            ->groupBy('latest.bank_id', 'latest.currency_id');
    }
}
