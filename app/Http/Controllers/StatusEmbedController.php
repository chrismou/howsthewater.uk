<?php

namespace App\Http\Controllers;

use App\Data\StatusEmbed;
use App\Models\BathingWater;
use App\Models\Lake;
use App\Models\Region;
use App\Models\River;
use App\Services\Conditions\StatusEmbeds;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Each place's status as a small SVG image for other sites to show beside a link to its page.
 */
class StatusEmbedController extends Controller
{
    /**
     * How long the edge may go on serving an image past its time while it fetches the next one.
     */
    private const STALE_SECONDS = 60;

    public function spot(Request $request, Region $region, string $river, string $spot, StatusEmbeds $embeds): Response
    {
        $mainRiver = $this->mainRiver($region, $river);
        $publishedSpot = $mainRiver->spots()->where('slug', $spot)->where('is_published', true)->firstOrFail();

        return $this->svg($request, $embeds->forSpot($region, $mainRiver, $publishedSpot));
    }

    public function river(Request $request, Region $region, string $river, StatusEmbeds $embeds): Response
    {
        return $this->svg($request, $embeds->forRiver($region, $this->mainRiver($region, $river)), 'river');
    }

    public function beach(Request $request, Region $region, BathingWater $beach, StatusEmbeds $embeds): Response
    {
        return $this->svg($request, $embeds->forBeach($region, $beach));
    }

    public function lake(Request $request, Region $region, Lake $lake, StatusEmbeds $embeds): Response
    {
        return $this->svg($request, $embeds->forLake($region, $lake));
    }

    /**
     * The river by its slug in the region, without the centreline that route binding would load, as the image never
     * draws it and any page on the web can ask for one. Tributaries have no pages, so no image either.
     */
    private function mainRiver(Region $region, string $slug): River
    {
        return $region->rivers()->main()->withoutCentreline()->where('slug', $slug)->firstOrFail();
    }

    /**
     * The image, kept out of search results (a dated status should not sit in image search) and allowed nothing but
     * its own markup (sandboxed, should someone open it directly), and allowed to show on any other site. `size=strip`
     * gives the short form and `theme=dark` the dark one; anything else is the light card. A place the summaries do
     * not hold yet has no image. The edge keeps it for a shorter time than a page (app.status_image_cache_seconds),
     * so it follows the data closely on the sites that show it.
     */
    private function svg(Request $request, ?StatusEmbed $embed, ?string $layout = null): Response
    {
        abort_if($embed === null, 404);

        $edgeSeconds = (int) config('app.status_image_cache_seconds');
        $browserSeconds = min(60, $edgeSeconds);

        return response()->view('embeds.status', [
            'embed' => $embed,
            'layout' => $layout ?? ($request->query('size') === 'strip' ? 'strip' : 'card'),
            'dark' => $request->query('theme') === 'dark',
        ], 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'Cache-Control' => "public, max-age={$browserSeconds}, s-maxage={$edgeSeconds}, stale-while-revalidate=".self::STALE_SECONDS,
        ]);
    }
}
