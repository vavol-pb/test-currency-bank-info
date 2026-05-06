<?php

namespace App\Services;

use App\Repositories\BankRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BankService
{
    public function __construct(private readonly BankRepository $banks)
    {
    }

    public function list(?string $search, int $perPage): LengthAwarePaginator
    {
        return $this->banks->paginateActive($search, min($perPage, 100));
    }

    public function details(string $bank): array
    {
        $bankRow = $this->banks->findActive($bank);

        abort_if($bankRow === null, 404, 'Bank not found.');

        return [
            'bank' => $bankRow,
            'current_rates' => $this->banks->currentRates((int) $bankRow->id),
            'branches' => $this->banks->branches((int) $bankRow->id),
        ];
    }
}
