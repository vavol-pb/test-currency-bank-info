<?php

namespace App\Services;

use App\Repositories\ExchangeRateRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ExchangeRateService
{
    public function __construct(private readonly ExchangeRateRepository $rates) {}

    public function list(array $filters, bool $latest, int $perPage): Collection|LengthAwarePaginator
    {
        if ($latest) {
            return $this->rates->latest($filters);
        }

        return $this->rates->paginate($filters, $perPage);
    }

    public function summary(?string $currency = null): array
    {
        $currency = $currency ? strtoupper($currency) : null;

        return [
            'nbu' => $this->rates->latestNbuRates($currency),
            'bank_average' => $this->rates->bankAverages($currency),
        ];
    }

    public function chart(array $filters): array
    {
        $filters['source'] ??= 'average';

        $rows = $this->rates->chart($filters);

        return [
            'data' => $rows,
            'chart' => $this->buildChart($rows),
        ];
    }

    public function current(array $filters): array
    {
        $rows = $this->rates->current($filters);

        return [
            'data' => $rows
                ->groupBy('currency_code')
                ->map(fn (Collection $rates, string $currency): array => [
                    'currency_code' => $currency,
                    'rates' => $rates->values(),
                ])
                ->values(),
        ];
    }

    public function statistics(array $filters): array
    {
        $rows = $this->rates->statistics($filters);

        return [
            'data' => $rows,
            'chart' => $this->buildChart($rows),
        ];
    }

    public function significantChanges(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->rates->significantChanges($filters, $perPage);
    }

    private function buildChart(Collection $rows): array
    {
        $labels = $rows->pluck('period')->unique()->values();
        $series = $rows->groupBy(fn ($row): string => trim($row->currency_code));

        return [
            'labels' => $labels,
            'datasets' => $series->map(fn ($items, string $label): array => [
                'label' => $label,
                'data' => $labels
                    ->map(fn ($period) => $this->roundedRate(optional($items->firstWhere('period', $period))->average_mid_rate))
                    ->values(),
            ])->values(),
        ];
    }

    private function roundedRate(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 2) : null;
    }
}
