<?php

namespace App\Events;

class SignificantRateChanged
{
    public function __construct(public readonly int $changeId) {}
}
