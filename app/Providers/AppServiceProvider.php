<?php

namespace App\Providers;

use App\Services\Conditions\ConditionsCache;
use App\Services\UptimeBovine\ScheduledTaskReporter;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ConditionsCache::class);
        // One instance, as it remembers every task that reports for `uptimebovine:sync`.
        $this->app->singleton(ScheduledTaskReporter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Search, feeds and the API do real work per request, so one client cannot tie up the server.
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Scheduled tasks tell UptimeBovine of each run, so a failed, long or missed run raises an alert.
        Event::macro('reportToUptimeBovine', function (string $taskName): Event {
            /** @var Event $this */
            return app(ScheduledTaskReporter::class)->attach($this, $taskName);
        });
    }
}
