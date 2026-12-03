<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    app()->detectEnvironment(fn () => 'production');
    config([
        'services.uptimebovine.key' => 'uak_test',
        'services.uptimebovine.url' => 'https://uptimebovine.com/api/v1/app',
        'app.timezone' => 'UTC',
    ]);
    Sleep::fake();
});

/**
 * Answer every call to UptimeBovine with the given responses in turn (200 once they run out).
 */
function fakeUptimeBovine(int ...$statuses): void
{
    $sequence = Http::sequence()->dontFailWhenEmpty()->whenEmpty(Http::response('OK'));

    foreach ($statuses as $status) {
        $sequence->push('', $status);
    }

    Http::fake(['uptimebovine.com/*' => $sequence]);
}

/**
 * Run an event's callbacks as the scheduler does around a run that exits with the given code.
 */
function runScheduledEvent(Event $event, int $exitCode = 0): void
{
    $event->callBeforeCallbacks(app());
    $event->exitCode = $exitCode;
    $event->callAfterCallbacks(app());
}

/**
 * The path after the key of each call sent to UptimeBovine.
 *
 * @return list<string>
 */
function uptimeBovinePaths(): array
{
    return Http::recorded()
        ->map(fn (array $pair) => (string) str(parse_url($pair[0]->url(), PHP_URL_PATH))->after('/api/v1/app/uak_test/'))
        ->values()
        ->all();
}

test('a run reports its start and end under one run id, with its schedule', function () {
    fakeUptimeBovine();
    $event = app(Schedule::class)->command('inspire')->dailyAt('03:30')->reportToUptimeBovine('inspire');

    runScheduledEvent($event);

    $paths = uptimeBovinePaths();
    expect($paths)->toHaveCount(2)
        ->and($paths[0])->toMatch('#^inspire/[0-9a-f-]{36}/start$#')
        ->and($paths[1])->toBe(str_replace('/start', '/end', $paths[0]));

    Http::assertSent(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $request->method() === 'POST'
            && $query === ['schedule' => '30 3 * * *', 'timezone' => 'UTC'];
    });
    Http::assertSent(fn (Request $request) => str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/end')
        && $request->data() === ['exit_code' => 0]);
});

test('a real run that fails reports its exit code and keeps it', function () {
    fakeUptimeBovine();
    $event = app(Schedule::class)->exec(PHP_BINARY.' -r "exit(3);"')->hourly()->reportToUptimeBovine('exits');

    $event->run(app());

    expect($event->exitCode)->toBe(3)
        ->and(uptimeBovinePaths()[1])->toMatch('#^exits/[0-9a-f-]{36}/fail$#');
    Http::assertSent(fn (Request $request) => $request->data() === ['exit_code' => 3]);
});

test('a task run in the background reports once, when it ends, whichever comes first in the chain', function (bool $backgroundFirst) {
    fakeUptimeBovine();
    $event = app(Schedule::class)->command('inspire')->daily();
    $event = $backgroundFirst
        ? $event->runInBackground()->reportToUptimeBovine('inspire')
        : $event->reportToUptimeBovine('inspire')->runInBackground();

    runScheduledEvent($event);
    runScheduledEvent($event, 1);

    expect(uptimeBovinePaths())->toBe(['inspire', 'inspire/fail']);
    Http::assertSent(fn (Request $request) => $request->data() === ['exit_code' => 1]);
})->with(['background first' => true, 'background last' => false]);

test('nothing is reported outside production, without a key, or over plain HTTP', function (string $environment, ?string $key, string $url) {
    fakeUptimeBovine();
    app()->detectEnvironment(fn () => $environment);
    config(['services.uptimebovine.key' => $key, 'services.uptimebovine.url' => $url]);

    runScheduledEvent(app(Schedule::class)->command('inspire')->hourly()->reportToUptimeBovine('inspire'));

    Http::assertNothingSent();
})->with([
    'outside production' => ['local', 'uak_test', 'https://uptimebovine.com/api/v1/app'],
    'no key' => ['production', null, 'https://uptimebovine.com/api/v1/app'],
    'plain HTTP' => ['production', 'uak_test', 'http://uptimebovine.com/api/v1/app'],
]);

test('a busy service is tried again', function () {
    fakeUptimeBovine(503);

    runScheduledEvent(app(Schedule::class)->command('inspire')->hourly()->reportToUptimeBovine('inspire'));

    expect(uptimeBovinePaths())->toHaveCount(3)
        ->and(uptimeBovinePaths()[1])->toEndWith('/start');
});

test('an unreachable service never fails the task and pauses reporting', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;

        throw new ConnectionException('Could not connect to https://uptimebovine.com/api/v1/app/uak_test/inspire');
    });
    Log::spy();
    $event = app(Schedule::class)->exec(PHP_BINARY.' -r "exit(0);"')->hourly()->reportToUptimeBovine('inspire');

    $event->run(app());

    // Three tries at the start, then nothing more while paused, and nothing logged.
    expect($event->exitCode)->toBe(0)
        ->and($attempts)->toBe(3)
        ->and(Cache::has('uptimebovine:unreachable'))->toBeTrue();
    Log::shouldNotHaveReceived('warning');
    Log::shouldNotHaveReceived('error');
});

test('a server error pauses reporting', function () {
    fakeUptimeBovine(500);

    runScheduledEvent(app(Schedule::class)->command('inspire')->hourly()->reportToUptimeBovine('inspire'));

    expect(uptimeBovinePaths())->toHaveCount(1);
});

test('a refused report is logged once, by task and status, without the key', function () {
    fakeUptimeBovine(404, 404);
    Log::spy();

    runScheduledEvent(app(Schedule::class)->command('inspire')->hourly()->reportToUptimeBovine('inspire'));

    expect(uptimeBovinePaths())->toHaveCount(2);
    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => $context === ['task' => 'inspire', 'status' => 404]
        && ! str_contains($message, 'uak_test'));
});

test('a broken cache never stops the task', function () {
    fakeUptimeBovine();
    Cache::shouldReceive('has')->andThrow(new RuntimeException('cache table missing'));
    $event = app(Schedule::class)->exec(PHP_BINARY.' -r "exit(3);"')->hourly()->reportToUptimeBovine('inspire');

    $event->run(app());

    expect($event->exitCode)->toBe(3);
});

test('every scheduled task reports under its own valid name', function () {
    fakeUptimeBovine();
    $events = app(Schedule::class)->events();

    foreach ($events as $event) {
        runScheduledEvent($event);
    }

    $taskNames = collect(uptimeBovinePaths())->map(fn (string $path) => str($path)->before('/')->toString())->unique();

    expect($taskNames)->toHaveCount(count($events))
        ->each->toMatch('/^[A-Za-z0-9][A-Za-z0-9.:_-]{0,99}$/');
});
