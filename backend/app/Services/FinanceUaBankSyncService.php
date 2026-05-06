<?php

namespace App\Services;

use App\Repositories\BankSyncRepository;
use App\Repositories\DataSyncRunRepository;
use App\Repositories\ExchangeRateSyncRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FinanceUaBankSyncService
{
    public function __construct(
        private readonly BankSyncRepository $banks,
        private readonly DataSyncRunRepository $syncRuns,
        private readonly ExchangeRateSyncRepository $exchangeRates,
    ) {}

    public function sync(): void
    {
        $sourceId = $this->exchangeRates->sourceId('finance_ua', 'Finance.ua API', 'https://finance.ua');
        $run = $this->syncRuns->start($sourceId, 'banks');

        try {
            $payload = Http::timeout(30)
                ->retry(2, 1000)
                ->get(config('bank_apis.finance_ua.banks_url'), ['locale' => config('bank_apis.finance_ua.locale')])
                ->throw()
                ->json();

            $processed = 0;
            $created = 0;
            $updated = 0;

            foreach ($this->listItems($payload) as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $name = data_get($item, 'name') ?? data_get($item, 'title') ?? data_get($item, 'longTitle');

                if ($name === null) {
                    continue;
                }

                $slug = data_get($item, 'slug') ?? Str::slug($name);
                $slug = $this->trackedBankSlug($slug, $name);

                if ($slug === null) {
                    continue;
                }

                $exists = $this->banks->exists($slug);

                $this->banks->upsertBank($slug, [
                    'name' => $name,
                    'description' => $this->description($item),
                    'logo_url' => $this->logo($item),
                    'website_url' => data_get($item, 'site') ?? data_get($item, 'website') ?? data_get($item, 'url'),
                    'phone' => data_get($item, 'phone') ?? data_get($item, 'hotline_phone'),
                    'email' => data_get($item, 'email'),
                    'legal_address' => data_get($item, 'legalAddress') ?? data_get($item, 'legal_address') ?? data_get($item, 'address'),
                    'rating' => $this->rating($item),
                    'is_active' => true,
                ]);

                $processed++;
                $exists ? $updated++ : $created++;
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
            return $payload;
        }

        foreach (['data', 'items', 'organizations', 'banks', 'result', 'responseData'] as $key) {
            $items = data_get($payload, $key);

            if (is_array($items)) {
                return array_is_list($items) ? $items : array_values($items);
            }
        }

        return [];
    }

    private function logo(array $item): ?string
    {
        $logo = data_get($item, 'logo') ?? data_get($item, 'logo_url') ?? data_get($item, 'image');

        if (is_array($logo)) {
            return $logo[0] ?? null;
        }

        return is_string($logo) ? $logo : null;
    }

    private function description(array $item): ?string
    {
        $description = data_get($item, 'description');

        if (is_string($description) && trim($description) !== '') {
            return $description;
        }

        foreach ((array) data_get($item, 'suluData', []) as $block) {
            if (! is_array($block) || data_get($block, 'blockId') !== 'about') {
                continue;
            }

            $text = data_get($block, 'text');

            if (is_array($text)) {
                $plainText = collect($text)
                    ->filter(fn (mixed $line): bool => is_string($line) && trim($line) !== '')
                    ->implode("\n\n");

                if ($plainText !== '') {
                    return $plainText;
                }
            }

            $richText = data_get($block, 'richText');

            if (is_string($richText) && trim($richText) !== '') {
                return trim(strip_tags($richText));
            }
        }

        return null;
    }

    private function rating(array $item): ?float
    {
        $rating = data_get($item, 'rating') ?? data_get($item, 'rate') ?? data_get($item, 'ratingBank');

        return is_numeric($rating) ? (float) $rating : null;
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
}
