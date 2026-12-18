<?php

namespace App\Http\Controllers;

use App\Models\Spot;
use Illuminate\View\View;

class EmbedController extends Controller
{
    /**
     * The page that explains the status images, with a well-known spot's own as the live example.
     */
    public function __invoke(): View
    {
        $example = Spot::query()
            ->onMainRiver()
            ->where('is_published', true)
            ->with('river.region')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->first();

        return view('embed', [
            'example' => $example,
            'exampleRiverSpotCount' => $example === null ? 0 : $example->river->spots()->where('is_published', true)->count(),
        ]);
    }
}
