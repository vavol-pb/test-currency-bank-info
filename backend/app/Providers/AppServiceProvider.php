<?php

namespace App\Providers;

use App\Events\SignificantRateChanged;
use App\Listeners\SendRateChangeNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(SignificantRateChanged::class, SendRateChangeNotifications::class);
    }
}
