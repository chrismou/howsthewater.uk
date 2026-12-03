<?php

namespace App\Actions\UptimeBovine;

use App\Services\UptimeBovine\ScheduledTaskReporter;
use App\Services\UptimeBovine\UptimeBovineApi;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

/**
 * Sends UptimeBovine the list of scheduled tasks that report to it, with their schedules, so a new task shows (and
 * alerts on a missed run) before it first runs, and one taken out of `routes/console.php` is shown as removed from
 * the schedule rather than missed. Sending the same list again changes nothing.
 */
class SyncScheduledTaskList
{
    /** UptimeBovine takes at most this many tasks in one list. */
    public const MAX_TASKS = 200;

    /** The longest wait honoured from a busy answer's Retry-After, so the queue worker is not held for long. */
    private const MAX_RETRY_AFTER_SECONDS = 30;

    /**
     * The counts UptimeBovine answers with: tasks new (shown as never run), whose schedule or timezone changed, listed
     * again after an earlier list removed them, left out of this list after an earlier one held them, and as they were.
     */
    private const COUNTS = ['created', 'updated', 'restored', 'removed', 'unchanged'];

    public function __construct(private ScheduledTaskReporter $reporter, private UptimeBovineApi $api)
    {
    }

    /**
     * Send the list, returning UptimeBovine's counts, or null when nothing may be sent (outside production, or
     * without a key).
     *
     * @return array<string, int>|null
     *
     * @throws RuntimeException when the list is empty, too long or refused, or UptimeBovine cannot be reached; the
     *                          message never carries the key.
     */
    public function handle(): ?array
    {
        $url = $this->api->applicationUrl();

        if ($url === null) {
            return null;
        }

        // Defining the schedule is what fills the reporter's list, should nothing have resolved it yet.
        app(Schedule::class);
        $tasks = $this->reporter->tasks();

        // An empty list would mark every task removed, so it can only mean the schedule failed to load.
        if ($tasks === []) {
            throw new RuntimeException('No scheduled tasks report to UptimeBovine, so the list was not sent.');
        }

        if (count($tasks) > self::MAX_TASKS) {
            throw new RuntimeException(sprintf('%d scheduled tasks report to UptimeBovine, over its limit of %d a list, so the list was not sent.', count($tasks), self::MAX_TASKS));
        }

        try {
            $response = $this->api->request()
                ->retry(3, fn (int $attempt, Throwable $exception) => $this->retryDelayMilliseconds($attempt, $exception), when: fn (Throwable $exception) => $this->isWorthRetrying($exception), throw: false)
                ->put($url, ['tasks' => $tasks]);
        } catch (ConnectionException) {
            throw new RuntimeException('UptimeBovine could not be reached, so the task list was not sent.');
        } catch (Throwable $exception) {
            // Not passed on, as its message would carry the key in the URL.
            throw new RuntimeException(sprintf('Sending the task list to UptimeBovine failed (%s).', $exception::class));
        }

        if (! $response->successful()) {
            throw new RuntimeException(sprintf('UptimeBovine refused the task list (status %d): %s', $response->status(), $this->errors($response->json('errors'))));
        }

        return collect(self::COUNTS)
            ->mapWithKeys(fn (string $count) => [$count => $response->json($count)])
            ->filter(fn (mixed $value) => is_int($value))
            ->all();
    }

    /**
     * A busy answer says how long to wait (Retry-After, capped); a lost connection waits a little longer each time.
     */
    private function retryDelayMilliseconds(int $attempt, Throwable $exception): int
    {
        $retryAfter = $exception instanceof RequestException ? $exception->response->header('Retry-After') : '';

        $seconds = is_numeric($retryAfter) ? (int) $retryAfter : 2 * $attempt;

        return min(max($seconds, 1), self::MAX_RETRY_AFTER_SECONDS) * 1000;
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
     * What a refusal's `errors` says, as one line whatever its shape.
     */
    private function errors(mixed $errors): string
    {
        if (blank($errors)) {
            return 'no reason given';
        }

        return is_string($errors) ? $errors : (string) json_encode($errors, JSON_UNESCAPED_SLASHES);
    }
}
