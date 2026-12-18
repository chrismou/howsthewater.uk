<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCanonicalStatusImage
{
    /**
     * Sends a status image asked for with anything but its own parameters to its one address, before any model is
     * looked up. The edge keeps a copy per address, so a stray or cache-busting parameter would otherwise reach the
     * database every time. A river's image has one size, so `size` is dropped there.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = implode('&', array_filter([
            $request->query('theme') === 'dark' ? 'theme=dark' : null,
            $request->query('size') === 'strip' && ! $request->routeIs('rivers.status') ? 'size=strip' : null,
        ]));

        // The raw string, as Symfony's own reorders it: the order is part of the address the edge stores.
        if ((string) $request->server('QUERY_STRING') === $canonical) {
            return $next($request);
        }

        return redirect()->to($request->url().($canonical === '' ? '' : "?{$canonical}"), 301)
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
