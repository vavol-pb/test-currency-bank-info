<?php

namespace App\Services;

use App\Repositories\CurrencyRepository;
use Illuminate\Support\Collection;

class CurrencyService
{
    public function __construct(private readonly CurrencyRepository $currencies)
    {
    }

    public function list(): Collection
    {
        return $this->currencies->supported();
    }
}
