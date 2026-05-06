<?php

namespace App\Repositories;

use App\Models\Currency;
use Illuminate\Support\Collection;

class CurrencyRepository
{
    public function supported(): Collection
    {
        return Currency::query()
            ->select('id', 'code', 'name', 'symbol')
            ->whereIn('code', $this->supportedCodes())
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    public function supportedCodes(): array
    {
        return array_map('strtoupper', config('bank_apis.currencies', ['USD', 'EUR', 'GBP', 'CHF', 'PLN']));
    }
}
