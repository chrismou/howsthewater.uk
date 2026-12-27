<?php

namespace App\Providers;

use App\Services\Conditions\ConditionsCache;
use App\Services\UptimeBovine\ScheduledTaskReporter;
use Illuminate\Console\Scheduling\Event;
use App\Http\Controllers\ContactController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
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

        // The contact form: a few sent messages in ten minutes and a day's worth from one address, with a looser cap
        // on every attempt, so someone correcting a typo is not shut out. Each is answered with the form.
        RateLimiter::for('contact', function (Request $request): array {
            $tooMany = fn (Request $request, array $headers) => app(ContactController::class)->tooMany($request, $headers);
            $wasAccepted = fn (Response $response): bool => $response->isRedirection();

            return [
                Limit::perMinutes(10, 30)->by('contact-attempts:'.$request->ip())->response($tooMany),
                Limit::perMinutes(10, 6)->by('contact-sent:'.$request->ip())->after($wasAccepted)->response($tooMany),
                Limit::perDay(20)->by('contact-sent-day:'.$request->ip())->after($wasAccepted)->response($tooMany),
            ];
        });

        // Scheduled tasks tell UptimeBovine of each run, so a failed, long or missed run raises an alert.
        Event::macro('reportToUptimeBovine', function (string $taskName): Event {
            /** @var Event $this */
            return app(ScheduledTaskReporter::class)->attach($this, $taskName);
        });
    }
}
