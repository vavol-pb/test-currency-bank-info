<?php

namespace App\Jobs;

use App\Services\FinanceUaBankSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncFinanceUaBanksJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(FinanceUaBankSyncService $syncService): void
    {
        $syncService->sync();
    }
}
