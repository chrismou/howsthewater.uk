<?php

namespace App\Services\UptimeBovine;

use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reports each run of a scheduled task to UptimeBovine, which alerts when a task fails, runs long or misses a run.
 * Nothing is sent outside production, or while `services.uptimebovine.key` is blank, so a copy of production's .env
 * elsewhere never reports under its task names. Nothing here (the cache included) can stop or fail the task. The URLs
 * carry the key, so they are never logged or reported.
 */
class ScheduledTaskReporter
{
    /** After a call that cannot get through, the scheduler skips reporting this long rather than wait on every task. */
    private const UNREACHABLE_PAUSE_SECONDS = 300;

    private const UNREACHABLE_CACHE_KEY = 'uptimebovine:unreachable';

    /** A refused call (a revoked key, the task limit) is logged at most this often per status. */
    private const REFUSAL_LOG_SECONDS = 3600;

    /**
     * Report the event's runs under the task name: start, then end or fail, under one run id. A task run in the
     * background finishes in another process, which cannot know the run id, so it reports once, when it ends. Both
     * are decided as the task runs, so `runInBackground()` may come before or after this in the chain.
     */
    public function attach(Event $event, string $taskName): Event
    {
        $runId = null;

        return $event
            ->before(function () use ($event, $taskName, &$runId): void {
                if ($event->runInBackground) {
                    return;
                }

                $runId = (string) Str::uuid();
                $this->send($event, $taskName, "{$taskName}/{$runId}/start");
            })
            ->onSuccess(function () use ($event, $taskName, &$runId): void {
                $this->send($event, $taskName, $runId === null ? $taskName : "{$taskName}/{$runId}/end");
            })
            ->onFailure(function () use ($event, $taskName, &$runId): void {
                $this->send($event, $taskName, $runId === null ? "{$taskName}/fail" : "{$taskName}/{$runId}/fail");
            });
    }

    /**
     * Send one call, with the task's schedule and exit code, swallowing any failure.
     */
    private function send(Event $event, string $taskName, string $path): void
    {
        try {
            $key = config('services.uptimebovine.key');
            $url = rtrim((string) config('services.uptimebovine.url'), '/');

            // Over plain HTTP the key would cross the network in the clear.
            if (! app()->isProduction() || blank($key) || ! str_starts_with($url, 'https://') || Cache::has(self::UNREACHABLE_CACHE_KEY)) {
                return;
            }

            $response = Http::acceptJson()
                ->timeout(10)
                ->connectTimeout(5)
                ->withoutRedirecting()
                ->retry([2000, 5000], when: fn (Throwable $exception) => $this->isWorthRetrying($exception), throw: false)
                ->withUserAgent(config('services.user_agent'))
                ->withQueryParameters([
                    'schedule' => $event->getExpression(),
                    'timezone' => $this->timezoneName($event),
                ])
                ->post("{$url}/{$key}/{$path}", array_filter([
                    'exit_code' => $event->exitCode,
                ], fn (?int $value) => $value !== null));

            $this->handleFailedResponse($response, $taskName);
        } catch (ConnectionException) {
            $this->pause();
        } catch (Throwable) {
            // Reporting must never fail the task, and the exception would carry the key in its URL.
        }
    }

    /**
     * Pause reporting while the service is down or busy, and log a refusal (a wrong key, the task limit) so it is
     * noticed, by task name and status only, as the URL carries the key.
     */
    private function handleFailedResponse(Response $response, string $taskName): void
    {
        if ($response->serverError()) {
            $this->pause();

            return;
        }

        if ($response->clientError() && Cache::add("uptimebovine:refused:{$response->status()}", true, self::REFUSAL_LOG_SECONDS)) {
            Log::warning('UptimeBovine refused a scheduled task report', ['task' => $taskName, 'status' => $response->status()]);
        }
    }

    private function pause(): void
    {
        try {
            Cache::put(self::UNREACHABLE_CACHE_KEY, true, self::UNREACHABLE_PAUSE_SECONDS);
        } catch (Throwable) {
            // Without the cache every call tries again, which is slower but still never fails the task.
        }
    }

    /**
     * Only a lost connection or a busy server (503) is worth another try; anything else will answer the same again.
     */
    private function isWorthRetrying(Throwable $exception): bool
    {
        return $exception instanceof ConnectionException
            || ($exception instanceof RequestException && $exception->response->status() === 503);
    }

    /**
     * The IANA name of the timezone the event's schedule is read in.
     */
    private function timezoneName(Event $event): string
    {
        $timezone = $event->timezone ?: config('app.timezone');

        return $timezone instanceof DateTimeZone ? $timezone->getName() : (string) $timezone;
    }
}
