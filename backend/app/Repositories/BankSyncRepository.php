<?php

namespace App\Repositories;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Support\Collection;

class BankSyncRepository
{
    public function exists(string $slug): bool
    {
        return Bank::query()->where('slug', $slug)->exists();
    }

    public function upsertBank(string $slug, array $attributes): Bank
    {
        return Bank::query()->updateOrCreate(['slug' => $slug], $attributes);
    }

    public function activeTrackedBanks(array $slugs): Collection
    {
        return Bank::query()
            ->where('is_active', true)
            ->whereIn('slug', $slugs)
            ->get(['id', 'slug']);
    }

    public function branchExists(int $bankId, string $externalId): bool
    {
        return BankBranch::query()
            ->where('bank_id', $bankId)
            ->where('external_id', $externalId)
            ->exists();
    }

    public function upsertBranch(int $bankId, string $externalId, array $attributes): BankBranch
    {
        return BankBranch::query()->updateOrCreate(
            ['bank_id' => $bankId, 'external_id' => $externalId],
            $attributes,
        );
    }
}
