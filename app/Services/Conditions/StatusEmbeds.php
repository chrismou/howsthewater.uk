<?php

namespace App\Services\Conditions;

use App\Data\LevelSummary;
use App\Data\RiverSummary;
use App\Data\SpotConditions;
use App\Data\SpotSummary;
use App\Data\StatusEmbed;
use App\Data\WaterBodySummary;
use App\Enums\LevelTrend;
use App\Enums\SpillRecency;
use App\Models\BathingWater;
use App\Models\Lake;
use App\Models\Region;
use App\Models\River;
use App\Models\Spot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * What each place's status image says, read from the cached region summaries alone, so an image costs no more than
 * a row of a listing. Null where the summary does not hold the place yet.
 */
class StatusEmbeds
{
    public function __construct(private RegionSummaries $summaries)
    {
    }

    public function forSpot(Region $region, River $river, Spot $spot): ?StatusEmbed
    {
        $summary = $this->riverSummary($region, $river)?->spots->firstWhere('id', $spot->id);

        if ($summary === null) {
            return null;
        }

        [$status, $tone] = $this->spotStatus($summary, $region);

        return new StatusEmbed(
            name: $summary->name,
            context: "{$summary->riverName}, {$region->name}",
            title: "{$summary->name}, {$summary->riverName}",
            status: $status,
            tone: $tone,
            details: array_values(array_filter([
                $summary->monitorCount === 0 ? null : $summary->monitorCount.' monitored '.Str::plural('overflow', $summary->monitorCount).' upstream',
                $this->levelLine($summary),
            ])),
            asOf: $summary->dataUpdatedAt ?? $summary->levelAt ?? $this->summaries->for($region)->generatedAt,
        );
    }

    /**
     * The river's overflows in one line, then each swimming spot with its own status, source to mouth.
     */
    public function forRiver(Region $region, River $river): ?StatusEmbed
    {
        $summary = $this->riverSummary($region, $river);

        if ($summary === null) {
            return null;
        }

        [$status, $tone] = $this->riverStatus($summary, $region);

        return new StatusEmbed(
            name: $summary->name,
            context: $region->name,
            title: $summary->name,
            status: $status,
            tone: $tone,
            rows: $summary->spots
                ->take(StatusEmbed::MAX_ROWS)
                ->map(fn (SpotSummary $spot) => [
                    'name' => $spot->name,
                    'status' => match (true) {
                        $spot->overflowDataIsStale() => 'Out of date',
                        default => $spot->spillRecency->briefLabel(),
                    },
                    'tone' => ! $spot->overflowDataIsStale() ? $spot->spillRecency->tone() : 'grey',
                ])
                ->values()
                ->all(),
            moreRows: max(0, $summary->spots->count() - StatusEmbed::MAX_ROWS),
            asOf: $summary->monitorsUpdatedAt ?? $this->summaries->for($region)->generatedAt,
        );
    }

    public function forBeach(Region $region, BathingWater $beach): ?StatusEmbed
    {
        $summary = $this->summaries->for($region)->beaches->firstWhere('slug', $beach->slug);

        return $summary === null ? null : $this->forWaterBody($summary, $region, 'Beach', array_filter([
            $summary->classification === null ? null : "Bathing water classification: {$summary->classification->value}",
        ]));
    }

    public function forLake(Region $region, Lake $lake): ?StatusEmbed
    {
        $summary = $this->summaries->for($region)->lakes->firstWhere('slug', $lake->slug);

        return $summary === null ? null : $this->forWaterBody($summary, $region, 'Lake', array_filter([
            $summary->bathingSiteCount === 0 ? null : $summary->bathingSiteCount.' designated bathing water '.Str::plural('site', $summary->bathingSiteCount),
        ]));
    }

    /**
     * @param  array<int, string>  $details
     */
    private function forWaterBody(WaterBodySummary $summary, Region $region, string $kind, array $details): StatusEmbed
    {
        [$status, $tone] = match (true) {
            $summary->overflowDataIsStale() => ['Overflow data out of date', 'grey'],
            default => [$summary->nearbySpillRecency->nearbyLabel(), $summary->nearbySpillRecency->tone()],
        };

        if ($summary->nearbyMonitorCount > 0) {
            array_unshift($details, $summary->nearbyMonitorCount.' monitored '.Str::plural('overflow', $summary->nearbyMonitorCount).' within 3 km');
        }

        if ($summary->hasIncreasedRisk()) {
            $details[] = 'Increased pollution risk forecast in force';
        }

        return new StatusEmbed(
            name: $summary->name,
            context: "{$kind} in {$region->name}",
            title: $summary->name,
            status: $status,
            tone: $tone,
            details: array_slice(array_values($details), 0, 2),
            asOf: $summary->overflowDataUpdatedAt ?? $this->summaries->for($region)->generatedAt,
        );
    }

    private function riverSummary(Region $region, River $river): ?RiverSummary
    {
        return $this->summaries->for($region)->rivers->firstWhere('id', $river->id);
    }

    /**
     * A spot's overflow state as its page gives it: out of date data and too few working monitors are said
     * before anything that could read as "no spills".
     *
     * @return array{0: string, 1: string}
     */
    private function spotStatus(SpotSummary $summary, Region $region): array
    {
        $working = $summary->monitorCount - $summary->offlineCount;

        return match (true) {
            $summary->overflowDataIsStale() => ['Overflow data out of date', 'grey'],
            $summary->spillRecency === SpillRecency::None && $summary->offlineCount > 0 && $summary->offlineCount >= $working => [
                "Only {$working} of {$summary->monitorCount} upstream monitors ".($working === 1 ? 'is' : 'are').' reporting',
                'grey',
            ],
            default => [$summary->spillRecency->label(), $summary->spillRecency->tone()],
        };
    }

    /**
     * The overflows on a river and its tributaries in one line, in the same order of concern as a spot's.
     *
     * @return array{0: string, 1: string}
     */
    private function riverStatus(RiverSummary $summary, Region $region): array
    {
        $working = $summary->monitorCount - $summary->offlineCount;

        return match (true) {
            ! $this->summaries->for($region)->hasOverflowData => [SpillRecency::NotCovered->label(), 'grey'],
            $summary->monitorCount === 0 => ['No monitored overflows on the river', 'grey'],
            $this->isStale($summary->monitorsUpdatedAt) => ['Overflow data out of date', 'grey'],
            $summary->dischargingNowCount > 0 => [
                $summary->dischargingNowCount.' '.Str::plural('overflow', $summary->dischargingNowCount).' discharging now',
                'red',
            ],
            $summary->spillsLast48HoursCount > 0 => ['Spills in the last 48 hours, none discharging now', 'amber'],
            $working === 0 => ['Every monitor on the river is offline', 'grey'],
            $summary->offlineCount >= $working => [
                "Only {$working} of {$summary->monitorCount} monitors ".($working === 1 ? 'is' : 'are').' reporting',
                'grey',
            ],
            default => ['No spills reported in the last 48 hours', 'green'],
        };
    }

    private function isStale(?Carbon $updatedAt): bool
    {
        return $updatedAt === null || $updatedAt->lessThan(now()->subHours(SpotConditions::STALE_AFTER_HOURS));
    }

    /**
     * The level at the spot's gauge in everyday words, or that its reading is too old to repeat.
     */
    private function levelLine(SpotSummary $summary): ?string
    {
        $phrase = LevelSummary::usualPhrase($summary->levelRelativeToTypical);

        if ($phrase === null) {
            return null;
        }

        if ($summary->levelIsStale()) {
            return 'River level: reading out of date';
        }

        $trend = match ($summary->levelTrend) {
            LevelTrend::Rising => ', rising',
            LevelTrend::Falling => ', falling',
            LevelTrend::Steady => ', steady',
            LevelTrend::Unknown => '',
        };

        return "River level: {$phrase}{$trend}";
    }
}
