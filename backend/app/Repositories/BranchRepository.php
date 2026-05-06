<?php

namespace App\Repositories;

use App\Models\BankBranch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BranchRepository
{
    public function activeWithBanks(?string $bank = null): Collection
    {
        return BankBranch::query()
            ->from('bank_branches as branches')
            ->join('banks', 'banks.id', '=', 'branches.bank_id')
            ->select(
                'branches.id',
                'branches.name',
                'branches.address',
                'branches.latitude',
                'branches.longitude',
                'branches.phone',
                'banks.id as bank_id',
                'banks.slug as bank_slug',
                'banks.name as bank_name',
                'banks.logo_url as bank_logo_url',
            )
            ->where('branches.is_active', true)
            ->where('banks.is_active', true)
            ->when($bank, function ($query, string $bank): void {
                $query->where(function ($query) use ($bank): void {
                    $query->where('banks.slug', $bank);

                    if (ctype_digit($bank)) {
                        $query->orWhere('banks.id', (int) $bank);
                    }
                });
            })
            ->get();
    }

    public function countsByBank(?string $bank = null): Collection
    {
        return BankBranch::query()
            ->from('bank_branches as branches')
            ->join('banks', 'banks.id', '=', 'branches.bank_id')
            ->select(
                'banks.slug as bank_slug',
                'banks.name as bank_name',
                DB::raw('COUNT(branches.id) as branches_count'),
            )
            ->where('branches.is_active', true)
            ->where('banks.is_active', true)
            ->when($bank, function ($query, string $bank): void {
                $query->where(function ($query) use ($bank): void {
                    $query->where('banks.slug', $bank);

                    if (ctype_digit($bank)) {
                        $query->orWhere('banks.id', (int) $bank);
                    }
                });
            })
            ->groupBy('banks.id', 'banks.slug', 'banks.name')
            ->orderBy('banks.name')
            ->get();
    }
}
