<?php

namespace App\Jobs;

use App\Services\NbuExchangeRateSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncNbuExchangeRatesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        private readonly ?string $date = null,
        private readonly bool $recordSignificantChanges = true,
    ) {}

    public function handle(NbuExchangeRateSyncService $syncService): void
    {
        $syncService->sync($this->date, $this->recordSignificantChanges);
    }
}
