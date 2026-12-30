<?php

use App\Models\BathingWater;
use App\Models\Lake;
use App\Models\OverflowMonitor;
use App\Models\Region;
use App\Models\River;
use App\Models\SpillEvent;
use App\Models\Spot;
use App\Actions\Ingest\RefreshRegions;
use Cron\CronExpression;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use App\Services\Conditions\AnnualReturnTotals;
use App\Services\Conditions\ChangedRegions;
use App\Services\Conditions\RegionSummaries;
use App\Services\Conditions\SpotConditionsService;
use App\Services\Conditions\WaterBodyConditionsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

it('tracks the regions marked changed until a refresh takes them', function () {
    [$first, $second] = Region::factory()->count(2)->create();
    $changed = app(ChangedRegions::class);

    $changed->mark([$first->id]);
    $changed->mark([$first->id]);

    expect($changed->take())->toBe([$first->id])
        ->and($changed->take())->toBe([]);

    $changed->markAll();

    expect($changed->take())->toEqualCanonicalizing([$first->id, $second->id]);
});

it('has ingests mark every region changed instead of rebuilding them', function (string $command) {
    $region = Region::factory()->create();
    Http::fake(['*' => Http::response(['items' => [], 'features' => []])]);

    $this->artisan($command)->run();

    expect(app(ChangedRegions::class)->take())->toBe([$region->id]);
})->with(['ingest:overflows', 'ingest:gauges', 'ingest:rainfall', 'ingest:floods', 'rivers:positions']);

it('marks only regions with beaches or lakes after the bathing water ingest', function () {
    $coastal = Region::factory()->create();
    Region::factory()->create();
    Lake::factory()->create(['region_id' => $coastal->id]);
    Http::fake(['environment.data.gov.uk/*' => Http::response(['result' => ['items' => []]]), 'map.sepa.org.uk/*' => Http::response(['features' => []])]);

    $this->artisan('ingest:bathing-waters')->assertSuccessful();

    expect(app(ChangedRegions::class)->take())->toBe([$coastal->id]);
});

it('rewrites changed regions\' cached conditions in place, so visitors never wait on a rebuild', function () {
    $region = Region::factory()->create();
    $river = River::factory()->create(['region_id' => $region->id]);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'river_metres' => 50000]);
    $beach = BathingWater::factory()->create(['region_id' => $region->id]);
    $service = app(SpotConditionsService::class);

    // Cached before an overflow upstream starts discharging.
    expect($service->for($spot)->dischargingNowCount)->toBe(0);

    $monitor = OverflowMonitor::factory()->discharging()->create(['river_id' => $river->id, 'river_metres' => 45000]);
    SpillEvent::factory()->ongoing()->create(['overflow_monitor_id' => $monitor->id]);
    app(ChangedRegions::class)->mark([$region->id]);

    $this->artisan('regions:refresh')->expectsOutputToContain('Refreshed 1 region: 1 spots, 1 beaches and 0 lakes.')->assertSuccessful();

    DB::enableQueryLog();

    expect($service->for($spot)->dischargingNowCount)->toBe(1)
        ->and(app(WaterBodyConditionsService::class)->forBeach($beach)->bathingWater->bathingWater->id)->toBe($beach->id)
        ->and(app(RegionSummaries::class)->for($region)->dischargingNowCount())->toBe(1)
        ->and(DB::getQueryLog())->toBeEmpty();
});

it('does nothing when no region changed, and refreshes every region with --all', function () {
    Region::factory()->count(2)->create();

    $this->artisan('regions:refresh')->expectsOutputToContain('No regions changed since the last refresh.')->assertSuccessful();
    $this->artisan('regions:refresh --all')->expectsOutputToContain('Refreshed 2 regions')->assertSuccessful();
});

it('keeps the marks when a refresh fails, so the next run retries those regions', function () {
    $region = Region::factory()->create();
    app(ChangedRegions::class)->mark([$region->id]);
    $this->mock(RefreshRegions::class)->shouldReceive('handle')->andThrow(new RuntimeException('Database went away'));

    expect(fn () => $this->artisan('regions:refresh')->run())->toThrow(RuntimeException::class);
    expect(app(ChangedRegions::class)->take())->toBe([$region->id]);
});

it('clears the marks on a full refresh, so the next run does not repeat it', function () {
    $region = Region::factory()->create();
    app(ChangedRegions::class)->mark([$region->id]);

    $this->artisan('regions:refresh --all')->assertSuccessful();

    expect(app(ChangedRegions::class)->take())->toBe([]);
});

it('refreshes only marked regions\' published main river spots and their lakes', function () {
    [$marked, $unmarked] = Region::factory()->count(2)->create();
    $river = River::factory()->create(['region_id' => $marked->id]);
    Spot::factory()->create(['river_id' => $river->id]);
    Spot::factory()->unpublished()->create(['river_id' => $river->id]);
    Spot::factory()->create(['river_id' => River::factory()->create(['region_id' => $marked->id, 'parent_river_id' => $river->id])->id]);
    Spot::factory()->create(['river_id' => River::factory()->create(['region_id' => $unmarked->id])->id]);
    Lake::factory()->create(['region_id' => $marked->id]);
    Lake::factory()->create(['region_id' => $unmarked->id]);
    app(ChangedRegions::class)->mark([$marked->id]);

    $this->artisan('regions:refresh')->expectsOutputToContain('Refreshed 1 region: 1 spots, 0 beaches and 1 lakes.')->assertSuccessful();
});

it('runs the refresh after every ingest, with overlap locks that cannot outlive a killed run for long', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events->last()->command)->toContain('regions:refresh')
        ->and($events->filter->withoutOverlapping)->each(fn ($event) => $event->expiresAt->toBeLessThanOrEqual(60))
        ->and($events->filter->withoutOverlapping->count())->toBe(9);
});

it('gives each quarter-hourly task its own minute, so none starts late behind another, with the refresh last', function () {
    $events = collect(app(Schedule::class)->events());
    $minutesPastTheHour = fn (Event $event) => collect(range(0, 59))
        ->filter(fn (int $minute) => (new CronExpression($event->getExpression()))->isDue(sprintf('2026-06-01 12:%02d:00', $minute)))
        ->values()
        ->all();

    $quarterHourly = $events
        ->filter(fn (Event $event) => count($minutesPastTheHour($event)) === 4)
        ->mapWithKeys(fn (Event $event) => [(string) str($event->command)->afterLast(' ') => $minutesPastTheHour($event)[0]])
        ->sort();

    expect($quarterHourly)->toHaveCount(5)
        ->and($quarterHourly->unique())->toHaveCount(5)
        ->and($quarterHourly->keys()->last())->toBe('regions:refresh');
});

it('makes the river and region comparisons work out again when the overflows a region shows change', function () {
    $region = Region::factory()->create(['slug' => 'yorkshire']);
    $river = River::factory()->create(['region_id' => $region->id]);
    Spot::factory()->create(['river_id' => $river->id, 'river_metres' => 50000]);
    $generation = fn () => (int) Cache::get(AnnualReturnTotals::GENERATION_KEY, 0);

    app(RefreshRegions::class)->handle([$region->id]);
    $before = $generation();

    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 40000]);
    app(RefreshRegions::class)->handle([$region->id]);
    expect($generation())->toBe($before + 1);

    // Nothing linked or unlinked: the cached comparisons stand.
    app(RefreshRegions::class)->handle([$region->id]);
    expect($generation())->toBe($before + 1);
});

it('reports a place that fails to refresh and refreshes the rest, retrying its region next run', function () {
    Exceptions::fake();
    $failing = Region::factory()->create();
    Spot::factory()->create(['river_id' => River::factory()->create(['region_id' => $failing->id])->id]);
    $working = Region::factory()->create();
    BathingWater::factory()->create(['region_id' => $working->id]);
    $spots = Mockery::mock(app(SpotConditionsService::class))->makePartial();
    $spots->shouldReceive('refresh')->andThrow(new RuntimeException('Spot could not be built'));
    $this->instance(SpotConditionsService::class, $spots);

    $this->artisan('regions:refresh --all')
        ->expectsOutputToContain('Refreshed 2 regions: 0 spots, 1 beaches and 0 lakes.')
        ->expectsOutputToContain('Some places failed to refresh in 1 region; they will be retried.')
        ->assertSuccessful();

    Exceptions::assertReported(fn (RuntimeException $exception) => $exception->getMessage() === 'Spot could not be built');
    expect(app(ChangedRegions::class)->take())->toBe([$failing->id]);
});

it('reports a region whose summary fails and still refreshes the other regions\' summaries', function () {
    Exceptions::fake();
    $failing = Region::factory()->create();
    $working = Region::factory()->create();
    $summaries = Mockery::mock(app(RegionSummaries::class))->makePartial();
    $summaries->shouldReceive('refresh')->with(Mockery::on(fn (Region $region) => $region->is($failing)))->andThrow(new RuntimeException('Summary could not be built'));
    $summaries->shouldReceive('refresh')->with(Mockery::on(fn (Region $region) => $region->is($working)))->passthru();
    $this->instance(RegionSummaries::class, $summaries);

    $this->artisan('regions:refresh --all')->assertSuccessful();

    Exceptions::assertReported(fn (RuntimeException $exception) => $exception->getMessage() === 'Summary could not be built');
    expect(app(ChangedRegions::class)->take())->toBe([$failing->id]);
});

it('finishes a refresh when the cache refuses an entry', function () {
    $region = Region::factory()->create();
    Spot::factory()->create(['river_id' => River::factory()->create(['region_id' => $region->id])->id, 'river_metres' => 50000]);
    refuseCacheWrites('SQLSTATE[22001]: Data too long for column \'value\'');

    $this->artisan('regions:refresh --all')
        ->expectsOutputToContain('Refreshed 1 region: 1 spots, 0 beaches and 0 lakes.')
        ->doesntExpectOutputToContain('failed to refresh')
        ->assertSuccessful();
});
