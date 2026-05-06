<?php

namespace App\Repositories;

use App\Models\DataSyncRun;

class DataSyncRunRepository
{
    public function start(?int $sourceId, string $type): DataSyncRun
    {
        return DataSyncRun::query()->create([
            'source_id' => $sourceId,
            'sync_type' => $type,
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    public function finish(
        DataSyncRun $run,
        string $status,
        int $processed,
        int $created,
        int $updated,
        ?string $error = null,
    ): void {
        $run->update([
            'status' => $status,
            'records_processed' => $processed,
            'records_created' => $created,
            'records_updated' => $updated,
            'error' => $error,
            'finished_at' => now(),
        ]);
    }
}
