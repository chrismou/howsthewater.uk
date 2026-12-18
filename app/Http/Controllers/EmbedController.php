<?php

namespace App\Http\Controllers;

use App\Services\Conditions\StatusEmbeds;
use Illuminate\View\View;

class EmbedController extends Controller
{
    /**
     * The page that explains the status images, with a well-known spot's own as the live example.
     */
    public function __invoke(StatusEmbeds $embeds): View
    {
        $example = $embeds->example();

        return view('embed', [
            'example' => $example['spot'] ?? null,
            'exampleRiverHeight' => $example['riverHeight'] ?? 0,
        ]);
    }
}
