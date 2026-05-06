<?php

namespace App\Jobs;

use App\Services\MinfinBankExchangeRateSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncMinfinBankExchangeRatesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(MinfinBankExchangeRateSyncService $syncService): void
    {
        $syncService->sync();
    }
}
