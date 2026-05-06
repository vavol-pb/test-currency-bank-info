<?php

namespace App\Http\Requests\Concerns;

trait NormalizesListInputs
{
    /**
     * @param  array<int, string>  $keys
     */
    protected function normalizeListInputs(array $keys): void
    {
        $normalized = [];

        foreach ($keys as $key) {
            if (! $this->has($key)) {
                continue;
            }

            $value = $this->input($key);

            $normalized[$key] = collect(is_array($value) ? $value : explode(',', (string) $value))
                ->map(fn ($item): string => trim((string) $item))
                ->filter()
                ->values()
                ->all();
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function supportedCurrencies(): array
    {
        $codes = array_map('strtoupper', config('bank_apis.currencies', ['USD', 'EUR', 'GBP', 'CHF', 'PLN']));

        return array_merge($codes, array_map('strtolower', $codes));
    }
}
