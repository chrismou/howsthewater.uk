<?php

namespace App\Services\UptimeBovine;

use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Where and how to reach UptimeBovine's application API. Its URLs carry the key, so they are never logged or reported.
 */
class UptimeBovineApi
{
    /**
     * The application's URL, key included, or null while nothing may be sent: outside production (so a copy of
     * production's .env elsewhere never reports under its task names), without a key, or over plain HTTP, where the
     * key would cross the network in the clear.
     */
    public function applicationUrl(): ?string
    {
        $key = config('services.uptimebovine.key');
        $url = rtrim((string) config('services.uptimebovine.url'), '/');

        if (! app()->isProduction() || blank($key) || ! str_starts_with($url, 'https://')) {
            return null;
        }

        return "{$url}/{$key}";
    }

    /**
     * A request with a short timeout that never follows a redirect, which would carry the key elsewhere.
     */
    public function request(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(10)
            ->connectTimeout(5)
            ->withoutRedirecting()
            ->withUserAgent(config('services.user_agent'));
    }

    /**
     * The IANA name of the timezone the event's schedule is read in.
     */
    public function timezoneName(Event $event): string
    {
        $timezone = $event->timezone ?: config('app.timezone');

        return $timezone instanceof DateTimeZone ? $timezone->getName() : (string) $timezone;
    }
}
