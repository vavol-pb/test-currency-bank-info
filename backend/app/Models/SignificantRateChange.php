<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignificantRateChange extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'previous_rate' => 'decimal:6',
            'current_rate' => 'decimal:6',
            'change_percent' => 'decimal:4',
            'threshold_percent' => 'decimal:2',
            'period_started_at' => 'datetime',
            'period_ended_at' => 'datetime',
            'detected_at' => 'datetime',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ExchangeRateSource::class, 'source_id');
    }
}
