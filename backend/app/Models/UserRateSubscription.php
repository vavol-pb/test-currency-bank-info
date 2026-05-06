<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRateSubscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'banks' => 'array',
            'currencies' => 'array',
            'is_active' => 'boolean',
            'email_notifications_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
