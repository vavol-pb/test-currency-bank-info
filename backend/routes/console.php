<?php

use App\Jobs\SyncFinanceUaBanksJob;
use App\Jobs\SyncFinanceUaBranchesJob;
use App\Jobs\SyncMinfinBankExchangeRatesJob;
use App\Jobs\SyncNbuExchangeRatesJob;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('exchange:sync {--continue-on-error : Continue syncing the next API after a failure}', function (): int {
    $jobs = [
        SyncFinanceUaBanksJob::class,
        SyncFinanceUaBranchesJob::class,
        SyncNbuExchangeRatesJob::class,
        SyncMinfinBankExchangeRatesJob::class,
    ];

    foreach ($jobs as $jobClass) {
        try {
            $this->components->task(class_basename($jobClass), function () use ($jobClass): bool {
                app()->call([app($jobClass), 'handle']);

                return true;
            });
        } catch (Throwable $exception) {
            $this->components->error(class_basename($jobClass).': '.$exception->getMessage());

            if (! $this->option('continue-on-error')) {
                return 1;
            }
        }
    }

    return 0;
})->purpose('Synchronize banks, branches, NBU rates, and Minfin bank rates from external APIs');

Artisan::command('exchange:prefetch-rates {--days=30 : Number of days to prefetch} {--date-from= : Start date in YYYY-MM-DD format} {--date-to= : End date in YYYY-MM-DD format}', function (): int {
    $dateTo = $this->option('date-to')
        ? Carbon::parse($this->option('date-to'))->startOfDay()
        : now('Europe/Kyiv')->startOfDay();

    $dateFrom = $this->option('date-from')
        ? Carbon::parse($this->option('date-from'))->startOfDay()
        : $dateTo->copy()->subDays(max((int) $this->option('days'), 1) - 1);

    if ($dateFrom->greaterThan($dateTo)) {
        $this->components->error('The --date-from value must be before or equal to --date-to.');

        return 1;
    }

    foreach (CarbonPeriod::create($dateFrom, $dateTo) as $date) {
        $dateString = $date->toDateString();

        try {
            $this->components->task('NBU '.$dateString, function () use ($dateString): bool {
                app()->call([new SyncNbuExchangeRatesJob($dateString, false), 'handle']);

                return true;
            });
        } catch (Throwable $exception) {
            $this->components->error('NBU '.$dateString.': '.$exception->getMessage());

            return 1;
        }
    }

    return 0;
})->purpose('Prefetch historical NBU exchange rates without emitting rate-change notifications');

Schedule::job(new SyncMinfinBankExchangeRatesJob)
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::job(new SyncNbuExchangeRatesJob)
    ->weekdays()
    ->dailyAt('15:35')
    ->timezone('Europe/Kyiv')
    ->withoutOverlapping();

Schedule::job(new SyncFinanceUaBanksJob)
    ->dailyAt('03:00')
    ->timezone('Europe/Kyiv')
    ->withoutOverlapping();

Schedule::job(new SyncFinanceUaBranchesJob)
    ->dailyAt('03:15')
    ->timezone('Europe/Kyiv')
    ->withoutOverlapping();
