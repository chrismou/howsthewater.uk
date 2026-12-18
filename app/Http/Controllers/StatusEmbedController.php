<?php

namespace App\Http\Controllers;

use App\Data\StatusEmbed;
use App\Models\BathingWater;
use App\Models\Lake;
use App\Models\Region;
use App\Models\River;
use App\Models\Spot;
use App\Services\Conditions\StatusEmbeds;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Each place's status as a small SVG image for other sites to show beside a link to its page.
 */
class StatusEmbedController extends Controller
{
    public function spot(Request $request, Region $region, River $river, Spot $spot, StatusEmbeds $embeds): Response
    {
        abort_unless($spot->is_published, 404);
        abort_if($river->isTributary(), 404);

        return $this->svg($request, $embeds->forSpot($region, $river, $spot));
    }

    public function river(Request $request, Region $region, River $river, StatusEmbeds $embeds): Response
    {
        abort_if($river->isTributary(), 404);

        return $this->svg($request, $embeds->forRiver($region, $river), 'river');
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
     * The image, kept out of search results (a dated status should not sit in image search) and allowed nothing but
     * its own inline styles. `size=strip` gives the short form and `theme=dark` the dark one; anything else is the
     * light card. A place the summaries do not hold yet has no image.
     */
    private function svg(Request $request, ?StatusEmbed $embed, ?string $layout = null): Response
    {
        abort_if($embed === null, 404);

        return response()->view('embeds.status', [
            'embed' => $embed,
            'layout' => $layout ?? ($request->query('size') === 'strip' ? 'strip' : 'card'),
            'dark' => $request->query('theme') === 'dark',
        ], 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
