<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRateSnapshot extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'buy_rate' => 'decimal:6',
            'sell_rate' => 'decimal:6',
            'official_rate' => 'decimal:6',
            'mid_rate' => 'decimal:6',
            'effective_at' => 'datetime',
            'fetched_at' => 'datetime',
            'raw_payload' => 'array',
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
