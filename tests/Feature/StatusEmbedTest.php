<?php

use App\Data\StatusEmbed;
use App\Enums\BathingWaterClassification;
use App\Models\BathingWater;
use App\Models\Lake;
use App\Models\OverflowMonitor;
use App\Models\Region;
use App\Models\River;
use App\Models\Spot;
use App\Services\Conditions\RegionSummaries;
use App\Services\Conditions\SpotConditionsService;
use Illuminate\Support\Carbon;

/**
 * @return array{0: Region, 1: River, 2: Spot}
 */
function embedSpot(): array
{
    $region = Region::factory()->create(['name' => 'Yorkshire', 'slug' => 'yorkshire']);
    $river = River::factory()->create(['region_id' => $region->id, 'name' => 'River Wharfe', 'slug' => 'wharfe']);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'name' => 'Ilkley', 'slug' => 'ilkley', 'river_metres' => 50000]);

    return [$region, $river, $spot];
}

it('serves a spot\'s status as an svg image with the time its data is from', function () {
    [$region, $river, $spot] = embedSpot();
    $this->travelTo(Carbon::parse('2026-12-17 14:20', 'Europe/London'));
    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 40000, 'source_updated_at' => now()->subMinutes(5)]);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'")
        ->assertSee('<svg xmlns="http://www.w3.org/2000/svg" width="360" height="'.StatusEmbed::CARD_HEIGHT.'"', false)
        ->assertSee('>Ilkley</text>', false)
        ->assertSee('River Wharfe, Yorkshire')
        ->assertSee('No upstream spills reported in 48h')
        ->assertSee('As of 14:15, 17 Dec')
        ->assertDontSee('safe');
});

it('lets the edge cache the image like a page', function () {
    [$region, $river, $spot] = embedSpot();

    $cacheControl = $this->get(route('spots.status', [$region, $river, $spot]))->assertOk()->headers->get('Cache-Control');

    expect($cacheControl)->toContain('public')->toContain('s-maxage=300');
});

it('says in the image when an overflow is discharging upstream', function () {
    [$region, $river, $spot] = embedSpot();
    OverflowMonitor::factory()->discharging()->create(['river_id' => $river->id, 'river_metres' => 40000]);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('Discharging upstream now')
        ->assertSee('#fbe3da');
});

it('never shows old overflow data as no spills', function () {
    [$region, $river, $spot] = embedSpot();
    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 40000, 'source_updated_at' => now()->subHours(9)]);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('Overflow data out of date')
        ->assertDontSee('No upstream spills reported')
        ->assertDontSee('#ddefe2');
});

it('leads with how few monitors are reporting when half or more are offline', function () {
    [$region, $river, $spot] = embedSpot();
    OverflowMonitor::factory()->offline()->count(2)->create(['river_id' => $river->id, 'river_metres' => 40000]);
    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 41000]);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('Only 1 of 3 upstream monitors is reporting')
        ->assertDontSee('No upstream spills reported');
});

it('says a spot has no monitored overflows upstream instead of showing it as clear', function () {
    [$region, $river, $spot] = embedSpot();

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('No monitored overflows upstream')
        ->assertDontSee('#ddefe2');
});

it('says overflow data is not available in a region whose feed is not read', function () {
    $region = Region::factory()->create(['slug' => 'elsewhere', 'overflow_feeds' => []]);
    $river = River::factory()->create(['region_id' => $region->id, 'slug' => 'river']);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'slug' => 'spot', 'river_metres' => 50000]);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('Overflow data not available here yet');
});

it('shows the overflow status in Wales as it does elsewhere', function () {
    $region = Region::factory()->create(['name' => 'Wales', 'slug' => 'wales', 'overflow_feeds' => ['welsh_water']]);
    $river = River::factory()->create(['region_id' => $region->id, 'name' => 'River Usk', 'slug' => 'usk']);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'name' => 'Brecon', 'slug' => 'brecon', 'river_metres' => 50000]);
    OverflowMonitor::factory()->discharging()->create(['river_id' => $river->id, 'river_metres' => 40000, 'company' => 'Dŵr Cymru Welsh Water']);

    $this->get(route('spots.status', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('Discharging upstream')
        ->assertDontSee('on the page');

    $this->get(route('rivers.status', [$region, $river]))
        ->assertOk()
        ->assertSee('1 overflow discharging now')
        ->assertSee('Discharging upstream')
        ->assertDontSee('n the page');
});

it('gives the short strip and the dark colours when asked', function () {
    [$region, $river, $spot] = embedSpot();
    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 40000]);

    $this->get(route('spots.status', [$region, $river, $spot]).'?size=strip&theme=dark')
        ->assertOk()
        ->assertSee('height="'.StatusEmbed::STRIP_HEIGHT.'"', false)
        ->assertSee('Ilkley, River Wharfe')
        ->assertSee('#16262f')
        ->assertDontSee('#fffdf8');
});

it('escapes names in the image and cuts long ones', function () {
    $region = Region::factory()->create(['name' => 'Yorkshire', 'slug' => 'yorkshire']);
    $river = River::factory()->create(['region_id' => $region->id, 'name' => 'River <Aire> & Calder', 'slug' => 'aire']);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'name' => 'A very long name for a swimming spot that runs on and on', 'slug' => 'long', 'river_metres' => 50000]);

    $svg = $this->get(route('spots.status', [$region, $river, $spot]))->assertOk()->getContent();

    expect($svg)->toContain('River &lt;Aire&gt; &amp; Calder')
        ->not->toContain('<Aire>')
        ->toContain('A very long name for a swimming spot tha...')
        ->and(simplexml_load_string($svg))->not->toBeFalse();
});

it('lists a river\'s swimming spots source to mouth with a status each', function () {
    [$region, $river, $spot] = embedSpot();
    Spot::factory()->create(['river_id' => $river->id, 'name' => 'Otley', 'slug' => 'otley', 'river_metres' => 60000]);
    OverflowMonitor::factory()->create(['river_id' => $river->id, 'river_metres' => 40000]);
    OverflowMonitor::factory()->discharging()->create(['river_id' => $river->id, 'river_metres' => 55000]);

    $this->get(route('rivers.status', [$region, $river]))
        ->assertOk()
        ->assertSee('height="'.StatusEmbed::riverHeight(2).'"', false)
        ->assertSee('1 overflow discharging now')
        ->assertSeeInOrder(['>Ilkley</text>', 'No upstream spills in 48h', '>Otley</text>', 'Discharging upstream'], false);
});

it('says how many more swimming spots a long river has', function () {
    [$region, $river] = embedSpot();
    Spot::factory()->count(9)->sequence(fn ($sequence) => ['slug' => "spot-{$sequence->index}", 'river_metres' => 51000 + $sequence->index])->create(['river_id' => $river->id]);

    $this->get(route('rivers.status', [$region, $river]))
        ->assertOk()
        ->assertSee('height="'.StatusEmbed::riverHeight(10).'"', false)
        ->assertSee('and 2 more swimming spots');
});

it('shows a beach with its nearby overflows and classification, and a lake with its bathing sites', function () {
    $region = Region::factory()->create(['name' => 'North West', 'slug' => 'north-west']);
    $beach = BathingWater::factory()->create(['region_id' => $region->id, 'name' => 'St Annes', 'slug' => 'st-annes', 'classification' => BathingWaterClassification::Good]);
    $lake = Lake::factory()->create(['region_id' => $region->id, 'name' => 'Windermere', 'slug' => 'windermere']);
    OverflowMonitor::factory()->discharging()->create(['latitude' => $beach->latitude + 0.005, 'longitude' => $beach->longitude]);

    $this->get(route('beaches.status', [$region, $beach]))
        ->assertOk()
        ->assertSee('St Annes')
        ->assertSee('Beach in North West')
        ->assertSee('Overflow discharging nearby now')
        ->assertSee('Bathing water classification: Good');

    $this->get(route('lakes.status', [$region, $lake]))
        ->assertOk()
        ->assertSee('Windermere')
        ->assertSee('Lake in North West');
});

it('has no image for an unpublished spot, a tributary or a made-up place', function () {
    [$region, $river, $spot] = embedSpot();
    $hidden = Spot::factory()->unpublished()->create(['river_id' => $river->id, 'slug' => 'hidden']);
    $tributary = River::factory()->create(['region_id' => $region->id, 'parent_river_id' => $river->id, 'slug' => 'washburn']);

    $this->get(route('spots.status', [$region, $river, $hidden]))->assertNotFound();
    $this->get(route('rivers.status', [$region, $tributary]))->assertNotFound();
    $this->get("/yorkshire/rivers/wharfe/nowhere/status.svg")->assertNotFound();
});

it('draws the image from the cached region summary without building full conditions', function () {
    [$region, $river, $spot] = embedSpot();
    app(RegionSummaries::class)->refresh($region);

    $this->mock(SpotConditionsService::class)->shouldNotReceive('for', 'forMany', 'build');

    $this->get(route('spots.status', [$region, $river, $spot]))->assertOk();
    $this->get(route('rivers.status', [$region, $river]))->assertOk();
});

it('offers the embed code on spot, river, beach and lake pages, linking the image to the page', function () {
    [$region, $river, $spot] = embedSpot();
    $beach = BathingWater::factory()->create(['region_id' => $region->id, 'name' => 'Filey', 'slug' => 'filey']);
    $lake = Lake::factory()->create(['region_id' => $region->id, 'name' => 'Semerwater', 'slug' => 'semerwater']);

    $spotPage = route('spots.show', [$region, $river, $spot]);
    $spotImage = route('spots.status', [$region, $river, $spot]);

    $this->get($spotPage)
        ->assertOk()
        ->assertSee('href="#embed"', false)
        ->assertSee('Show this on your own site')
        ->assertSee(e('<a href="'.$spotPage.'"><img src="'.$spotImage.'" alt="Storm overflow status for Ilkley, River Wharfe, from '), false)
        ->assertSee(e('width="360" height="'.StatusEmbed::CARD_HEIGHT.'" loading="lazy"></a>'), false);

    $this->get(route('rivers.show', [$region, $river]))->assertOk()->assertSee(route('rivers.status', [$region, $river]))->assertSee(e('height="'.StatusEmbed::riverHeight(1).'"'), false);
    $this->get(route('beaches.show', [$region, $beach]))->assertOk()->assertSee(route('beaches.status', [$region, $beach]));
    $this->get(route('lakes.show', [$region, $lake]))->assertOk()->assertSee(route('lakes.status', [$region, $lake]));
});

it('serves the embed page ahead of region slugs with a live example, links it from the footer and lists it in the sitemap', function () {
    [$region, $river, $spot] = embedSpot();

    $this->get('/embed')
        ->assertOk()
        ->assertSee('Embed a status image on your site')
        ->assertSee('It never says that water is safe or clean')
        ->assertSee(route('spots.status', [$region, $river, $spot]).'?size=strip')
        ->assertSee(route('rivers.status', [$region, $river]));
    $this->get(route('home'))->assertSee(route('embed'));
    $this->get(route('sitemap'))->assertSee(route('embed'));
});

it('offers Dark and Slim switches with the code, and no Slim on a river, whose image has one form', function () {
    $region = Region::factory()->create(['slug' => 'yorkshire']);
    $river = River::factory()->create(['region_id' => $region->id, 'slug' => 'wharfe']);
    $spot = Spot::factory()->create(['river_id' => $river->id, 'slug' => 'ilkley']);

    $this->get(route('spots.show', [$region, $river, $spot]))
        ->assertOk()
        ->assertSee('data-embed-option="theme=dark"', false)
        ->assertSee('data-embed-option="size=strip"', false)
        ->assertSee('data-embed-strip-height="'.StatusEmbed::STRIP_HEIGHT.'"', false)
        ->assertSee('height=&quot;{height}&quot;', false);

    $this->get(route('rivers.show', [$region, $river]))
        ->assertOk()
        ->assertSee('data-embed-option="theme=dark"', false)
        ->assertDontSee('data-embed-option="size=strip"', false);
});
