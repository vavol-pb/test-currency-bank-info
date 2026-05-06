<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class HistoricalBankExchangeRateSeeder extends Seeder
{
    private const SOURCE_CODE = 'minfin';
    private const SEED_MARKER = 'seeded_minfin_bank_history';

    /**
     * Seed synthetic bank cash rates for the last week.
     */
    public function run(): void
    {
        $now = now();
        $dateTo = $now->copy()->startOfDay();
        $dateFrom = $dateTo->copy()->subDays(6);

        $sourceId = $this->sourceId($now);
        $baseCurrencyId = $this->currencyId('UAH', 'Ukrainian Hryvnia', false, $now);

        $this->deletePreviousSeedRows($sourceId, $dateFrom, $dateTo);

        $rows = [];

        foreach ($this->bankIds($now) as $bankIndex => $bankId) {
            foreach ($this->ratesByCurrency() as $currencyCode => $rate) {
                $currencyId = $this->currencyId($currencyCode, null, true, $now);

                for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                    $effectiveAt = $dateFrom->copy()->addDays($dayOffset)->setTime(12, 0);
                    $buyRate = round($rate['buy'] + $this->variation($bankIndex, $dayOffset, $rate['step']), 6);
                    $sellRate = round($buyRate + $rate['spread'], 6);

                    $rows[] = [
                        'source_id' => $sourceId,
                        'bank_id' => $bankId,
                        'currency_id' => $currencyId,
                        'base_currency_id' => $baseCurrencyId,
                        'rate_type' => 'bank_cash',
                        'buy_rate' => $buyRate,
                        'sell_rate' => $sellRate,
                        'official_rate' => null,
                        'mid_rate' => round(($buyRate + $sellRate) / 2, 6),
                        'effective_at' => $effectiveAt,
                        'fetched_at' => $now,
                        'raw_payload' => json_encode([
                            'source' => self::SEED_MARKER,
                            'currency' => $currencyCode,
                            'generated_for_date' => $effectiveAt->toDateString(),
                        ]),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('exchange_rate_snapshots')->insert($chunk);
        }
    }

    private function sourceId(Carbon $now): int
    {
        DB::table('exchange_rate_sources')->updateOrInsert(
            ['code' => self::SOURCE_CODE],
            [
                'name' => 'MinFin API',
                'base_url' => 'https://minfin.com.ua',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        return (int) DB::table('exchange_rate_sources')->where('code', self::SOURCE_CODE)->value('id');
    }

    private function currencyId(string $code, ?string $name, bool $isActive, Carbon $now): int
    {
        DB::table('currencies')->updateOrInsert(
            ['code' => strtoupper($code)],
            [
                'name' => $name,
                'is_active' => $isActive,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        return (int) DB::table('currencies')->where('code', strtoupper($code))->value('id');
    }

    /**
     * @return array<int, int>
     */
    private function bankIds(Carbon $now): array
    {
        $names = [
            'privatbank' => 'PrivatBank',
            'monobank' => 'monobank',
            'oschadbank' => 'Oschadbank',
            'raiffeisen-bank' => 'Raiffeisen Bank',
            'pumb' => 'PUMB',
        ];

        return collect(config('bank_apis.tracked_banks', []))
            ->map(function (array $bank) use ($names, $now): int {
                $slug = $bank['slug'];

                DB::table('banks')->updateOrInsert(
                    ['slug' => $slug],
                    [
                        'name' => $names[$slug] ?? $slug,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );

                return (int) DB::table('banks')->where('slug', $slug)->value('id');
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{buy: float, spread: float, step: float}>
     */
    private function ratesByCurrency(): array
    {
        $defaults = [
            'USD' => ['buy' => 41.25, 'spread' => 0.35, 'step' => 0.05],
            'EUR' => ['buy' => 47.10, 'spread' => 0.45, 'step' => 0.06],
            'GBP' => ['buy' => 53.40, 'spread' => 0.60, 'step' => 0.08],
            'CHF' => ['buy' => 50.20, 'spread' => 0.55, 'step' => 0.07],
            'PLN' => ['buy' => 11.00, 'spread' => 0.18, 'step' => 0.02],
        ];

        return collect(config('bank_apis.currencies', array_keys($defaults)))
            ->mapWithKeys(fn (string $code): array => [strtoupper($code) => $defaults[strtoupper($code)] ?? ['buy' => 40.00, 'spread' => 0.40, 'step' => 0.04]])
            ->all();
    }

    private function variation(int $bankIndex, int $dayOffset, float $step): float
    {
        return (($bankIndex - 2) * $step) + (($dayOffset - 3) * ($step / 2));
    }

    private function deletePreviousSeedRows(int $sourceId, Carbon $dateFrom, Carbon $dateTo): void
    {
        DB::table('exchange_rate_snapshots')
            ->where('source_id', $sourceId)
            ->where('rate_type', 'bank_cash')
            ->whereBetween('effective_at', [$dateFrom, $dateTo->copy()->endOfDay()])
            ->where('raw_payload', 'like', '%'.self::SEED_MARKER.'%')
            ->delete();
    }
}
