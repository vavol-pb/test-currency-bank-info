<?php

namespace App\Jobs;

use App\Services\FinanceUaBranchSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncFinanceUaBranchesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(FinanceUaBranchSyncService $syncService): void
    {
        $syncService->sync();
    }
}
