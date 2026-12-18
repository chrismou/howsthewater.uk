<?php

namespace App\Services\Conditions;

use App\Data\LevelSummary;
use App\Data\RegionSummary;
use App\Data\RiverSummary;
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
        $regionSummary = $this->summaries->for($region);
        $summary = $regionSummary->rivers->firstWhere('id', $river->id)?->spots->firstWhere('id', $spot->id);

        if ($summary === null) {
            return null;
        }

        [$status, $tone] = $this->spotStatus($summary);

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
            asOf: $summary->dataUpdatedAt ?? $regionSummary->generatedAt,
        );
    }

    /**
     * The well-known spot the /embed page shows as its live example, with the height of its river's image (from the
     * same summary the image is drawn from, so the two agree). Null before any spot is published.
     *
     * @return array{spot: Spot, riverHeight: int}|null
     */
    public function example(): ?array
    {
        $spot = Spot::query()
            ->onMainRiver()
            ->where('is_published', true)
            ->with('river.region')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->first();

        if ($spot === null) {
            return null;
        }

        $spotCount = $this->summaries->for($spot->river->region)->rivers->firstWhere('id', $spot->river_id)?->spots->count() ?? 0;

        return ['spot' => $spot, 'riverHeight' => StatusEmbed::riverHeight($spotCount)];
    }

    /**
     * The river's overflows in one line, then each swimming spot with its own status, source to mouth.
     */
    public function forRiver(Region $region, River $river): ?StatusEmbed
    {
        $regionSummary = $this->summaries->for($region);
        $summary = $regionSummary->rivers->firstWhere('id', $river->id);

        if ($summary === null) {
            return null;
        }

        [$status, $tone] = $this->riverStatus($summary, $regionSummary);

        return new StatusEmbed(
            name: $summary->name,
            context: $region->name,
            title: $summary->name,
            status: $status,
            tone: $tone,
            rows: $summary->spots
                ->take(StatusEmbed::MAX_ROWS)
                ->map(function (SpotSummary $spot) {
                    [$status, $tone] = $this->spotStatus($spot, brief: true);

                    return ['name' => $spot->name, 'status' => $status, 'tone' => $tone];
                })
                ->values()
                ->all(),
            moreRows: max(0, $summary->spots->count() - StatusEmbed::MAX_ROWS),
            asOf: $summary->dataUpdatedAt() ?? $regionSummary->generatedAt,
        );
    }

    public function forBeach(Region $region, BathingWater $beach): ?StatusEmbed
    {
        $regionSummary = $this->summaries->for($region);
        $summary = $regionSummary->beaches->firstWhere('slug', $beach->slug);

        return $summary === null ? null : $this->forWaterBody($summary, $region, $regionSummary, 'Beach', array_filter([
            $summary->classification === null ? null : "Bathing water classification: {$summary->classification->value}",
        ]));
    }

    public function forLake(Region $region, Lake $lake): ?StatusEmbed
    {
        $regionSummary = $this->summaries->for($region);
        $summary = $regionSummary->lakes->firstWhere('slug', $lake->slug);

        return $summary === null ? null : $this->forWaterBody($summary, $region, $regionSummary, 'Lake', array_filter([
            $summary->bathingSiteCount === 0 ? null : $summary->bathingSiteCount.' designated bathing water '.Str::plural('site', $summary->bathingSiteCount),
        ]));
    }

    /**
     * @param  array<int, string>  $details
     */
    private function forWaterBody(WaterBodySummary $summary, Region $region, RegionSummary $regionSummary, string $kind, array $details): StatusEmbed
    {
        $working = $summary->nearbyMonitorCount - $summary->nearbyOfflineCount;

        [$status, $tone] = match (true) {
            $summary->overflowDataIsStale() => ['Overflow data out of date', 'grey'],
            $this->fewReporting($summary->nearbySpillRecency, $summary->nearbyOfflineCount, $working) => [
                "Only {$working} of {$summary->nearbyMonitorCount} nearby monitors ".($working === 1 ? 'is' : 'are').' reporting',
                'grey',
            ],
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
            asOf: $summary->overflowDataUpdatedAt ?? $regionSummary->generatedAt,
        );
    }

    /**
     * A spot's overflow state as its page gives it: out of date data and too few working monitors are said
     * before anything that could read as "no spills". Brief is the few words of its row in a river's image.
     *
     * @return array{0: string, 1: string}
     */
    private function spotStatus(SpotSummary $summary, bool $brief = false): array
    {
        $working = $summary->monitorCount - $summary->offlineCount;

        return match (true) {
            $summary->overflowDataIsStale() => [$brief ? 'Out of date' : 'Overflow data out of date', 'grey'],
            $this->fewReporting($summary->spillRecency, $summary->offlineCount, $working) => [
                $brief
                    ? "Only {$working} of {$summary->monitorCount} reporting"
                    : "Only {$working} of {$summary->monitorCount} upstream monitors ".($working === 1 ? 'is' : 'are').' reporting',
                'grey',
            ],
            default => [$brief ? $summary->spillRecency->briefLabel() : $summary->spillRecency->label(), $summary->spillRecency->tone()],
        };
    }

    /**
     * Whether a quiet couple of days rests on half or fewer of the monitors, which the pages lead with rather than
     * "no spills" (PlaceHeadline).
     */
    private function fewReporting(SpillRecency $recency, int $offline, int $working): bool
    {
        return $recency === SpillRecency::None && $offline > 0 && $offline >= $working;
    }

    /**
     * The overflows on a river and its tributaries in one line, in the order the river page's headline checks them.
     *
     * @return array{0: string, 1: string}
     */
    private function riverStatus(RiverSummary $summary, RegionSummary $regionSummary): array
    {
        $working = $summary->monitorCount - $summary->offlineCount;

        return match (true) {
            ! $regionSummary->hasOverflowData => [SpillRecency::NotCovered->label(), 'grey'],
            $summary->monitorCount === 0 => ['No monitored overflows on the river', 'grey'],
            $summary->overflowDataIsStale() => ['Overflow data out of date', 'grey'],
            $working === 0 => ['Every monitor on the river is offline', 'grey'],
            $summary->dischargingNowCount > 0 => [
                $summary->dischargingNowCount.' '.Str::plural('overflow', $summary->dischargingNowCount).' discharging now',
                'red',
            ],
            $summary->spillsLast48HoursCount > 0 => ['Spilled in the last 48 hours, none now', 'amber'],
            $summary->offlineCount >= $working => [
                "Only {$working} of {$summary->monitorCount} monitors ".($working === 1 ? 'is' : 'are').' reporting',
                'grey',
            ],
            default => ['No spills reported in the last 48 hours', 'green'],
        };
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
