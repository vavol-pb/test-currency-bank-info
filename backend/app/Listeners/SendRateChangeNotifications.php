<?php

namespace App\Listeners;

use App\Events\SignificantRateChanged;
use App\Services\RateChangeNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendRateChangeNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function __construct(private readonly RateChangeNotificationService $notifications) {}

    public function handle(SignificantRateChanged $event): void
    {
        $this->notifications->notifySubscribers($event->changeId);
    }
}
