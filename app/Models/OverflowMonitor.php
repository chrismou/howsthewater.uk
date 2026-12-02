<?php

namespace App\Models;

use App\Data\SpotConditions;
use App\Enums\OverflowStatus;
use App\Services\Geo\OverflowSiteName;
use Database\Factories\OverflowMonitorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $external_id Water company monitor id, e.g. YWS00191
 * @property string|null $name
 * @property string|null $return_name
 * @property int|null $river_id
 * @property string $company
 * @property string|null $receiving_watercourse
 * @property float $latitude
 * @property float $longitude
 * @property int|null $river_metres Distance along river centreline from source
 * @property OverflowStatus $status
 * @property Carbon|null $status_started_at
 * @property Carbon|null $latest_event_started_at
 * @property Carbon|null $latest_event_ended_at
 * @property Carbon|null $source_updated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, \App\Models\OverflowAnnualReturn> $annualReturns
 * @property-read int|null $annual_returns_count
 * @property-read Collection<int, \App\Models\OverflowOfflinePeriod> $offlinePeriods
 * @property-read int|null $offline_periods_count
 * @property-read Collection<int, \App\Models\SpillEvent> $openSpillEvents
 * @property-read int|null $open_spill_events_count
 * @property-read Collection<int, \App\Models\OverflowMonitorPlace> $places
 * @property-read int|null $places_count
 * @property-read \App\Models\River|null $river
 * @property-read \App\Models\ShareImage|null $shareImage
 * @property-read Collection<int, \App\Models\SpillEvent> $spillEvents
 * @property-read int|null $spill_events_count
 * @method static \Database\Factories\OverflowMonitorFactory factory($count = null, $state = [])
 * @method static Builder<static>|OverflowMonitor newModelQuery()
 * @method static Builder<static>|OverflowMonitor newQuery()
 * @method static Builder<static>|OverflowMonitor query()
 * @method static Builder<static>|OverflowMonitor whereCompany($value)
 * @method static Builder<static>|OverflowMonitor whereCreatedAt($value)
 * @method static Builder<static>|OverflowMonitor whereExternalId($value)
 * @method static Builder<static>|OverflowMonitor whereId($value)
 * @method static Builder<static>|OverflowMonitor whereLatestEventEndedAt($value)
 * @method static Builder<static>|OverflowMonitor whereLatestEventStartedAt($value)
 * @method static Builder<static>|OverflowMonitor whereLatitude($value)
 * @method static Builder<static>|OverflowMonitor whereLongitude($value)
 * @method static Builder<static>|OverflowMonitor whereName($value)
 * @method static Builder<static>|OverflowMonitor whereReceivingWatercourse($value)
 * @method static Builder<static>|OverflowMonitor whereReturnName($value)
 * @method static Builder<static>|OverflowMonitor whereRiverId($value)
 * @method static Builder<static>|OverflowMonitor whereRiverMetres($value)
 * @method static Builder<static>|OverflowMonitor whereSourceUpdatedAt($value)
 * @method static Builder<static>|OverflowMonitor whereStatus($value)
 * @method static Builder<static>|OverflowMonitor whereStatusStartedAt($value)
 * @method static Builder<static>|OverflowMonitor whereUpdatedAt($value)
 * @method static Builder<static>|OverflowMonitor worthIndexing()
 * @mixin \Eloquent
 */
class OverflowMonitor extends Model
{
    /** @use HasFactory<OverflowMonitorFactory> */
    use HasFactory;

    /** How many months back a spill keeps an overflow's page in search results. */
    public const int INDEXED_SPILL_MONTHS = 12;

    protected $fillable = [
        'external_id',
        'name',
        'return_name',
        'river_id',
        'company',
        'receiving_watercourse',
        'latitude',
        'longitude',
        'river_metres',
        'status',
        'status_started_at',
        'latest_event_started_at',
        'latest_event_ended_at',
        'source_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'status' => OverflowStatus::class,
            'status_started_at' => 'datetime',
            'latest_event_started_at' => 'datetime',
            'latest_event_ended_at' => 'datetime',
            'source_updated_at' => 'datetime',
        ];
    }

    /**
     * Overflow pages are addressed by the feed's id, lower case (/overflows/yws02215). Ids are unique across feeds.
     */
    public function getRouteKeyName(): string
    {
        return 'external_id';
    }

    public function getRouteKey(): string
    {
        return strtolower($this->external_id);
    }

    /**
     * Every feed's ids are upper case, so a lower case address finds them on any database collation.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->newQuery()->where($field ?? $this->getRouteKeyName(), strtoupper((string) $value))->first();
    }

    /** @return BelongsTo<River, $this> */
    public function river(): BelongsTo
    {
        return $this->belongsTo(River::class);
    }

    /** @return HasMany<SpillEvent, $this> */
    public function spillEvents(): HasMany
    {
        return $this->hasMany(SpillEvent::class)->orderByDesc('started_at');
    }

    /**
     * Events the feed has not reported an end for. Normally at most one.
     *
     * @return HasMany<SpillEvent, $this>
     */
    public function openSpillEvents(): HasMany
    {
        return $this->hasMany(SpillEvent::class)->whereNull('ended_at');
    }

    /**
     * Each year's official return for this overflow, newest first.
     *
     * @return HasMany<OverflowAnnualReturn, $this>
     */
    public function annualReturns(): HasMany
    {
        return $this->hasMany(OverflowAnnualReturn::class)->orderByDesc('year');
    }

    /**
     * The spots it is upstream of and the beaches and lakes it is near, as rebuilt by regions:refresh.
     *
     * @return HasMany<OverflowMonitorPlace, $this>
     */
    public function places(): HasMany
    {
        return $this->hasMany(OverflowMonitorPlace::class);
    }

    /** @return MorphOne<ShareImage, $this> */
    public function shareImage(): MorphOne
    {
        return $this->morphOne(ShareImage::class, 'shareable');
    }

    /** @return HasMany<OverflowOfflinePeriod, $this> */
    public function offlinePeriods(): HasMany
    {
        return $this->hasMany(OverflowOfflinePeriod::class)->orderByDesc('started_at');
    }

    /**
     * Whether the overflow's page has enough of its own for search results: it is discharging, has spilled in the
     * last INDEXED_SPILL_MONTHS months, or has a count in one of the two latest years' annual returns, zero included,
     * since the company's own "no spills" is a fact worth finding. Pages with neither (an id and dashes) are noindexed
     * and left out of the sitemap, which uses the same rule (scopeWorthIndexing()).
     */
    public function isWorthIndexing(): bool
    {
        $since = now()->subMonths(self::INDEXED_SPILL_MONTHS);
        $latestYear = OverflowAnnualReturn::latestYear();

        return $this->status === OverflowStatus::Discharging
            || $this->latest_event_started_at?->greaterThanOrEqualTo($since) === true
            || $this->latest_event_ended_at?->greaterThanOrEqualTo($since) === true
            || ($latestYear !== null && $this->annualReturns->contains(fn (OverflowAnnualReturn $return) => $return->year >= $latestYear - 1 && $return->counted_spills !== null));
    }

    /**
     * isWorthIndexing() as a query.
     *
     * @param  Builder<OverflowMonitor>  $query
     * @return Builder<OverflowMonitor>
     */
    public function scopeWorthIndexing(Builder $query): Builder
    {
        $since = now()->subMonths(self::INDEXED_SPILL_MONTHS);
        $latestYear = OverflowAnnualReturn::latestYear();

        return $query->where(fn (Builder $query) => $query
            ->where('status', OverflowStatus::Discharging)
            ->orWhere('latest_event_started_at', '>=', $since)
            ->orWhere('latest_event_ended_at', '>=', $since)
            ->when($latestYear !== null, fn (Builder $query) => $query->orWhereHas('annualReturns', fn (Builder $returns) => $returns->where('year', '>=', $latestYear - 1)->whereNotNull('counted_spills'))));
    }

    /**
     * The overflow's name: the feed's own, else its annual return's. Null when neither has one (a Stream overflow
     * with no matching return).
     */
    public function displayName(): ?string
    {
        return $this->name ?? $this->return_name;
    }

    /**
     * The name to show it by: its own, else "Storm overflow YWS02215".
     */
    public function titleName(): string
    {
        return $this->displayName() ?? "Storm overflow {$this->external_id}";
    }

    /**
     * The company without "Ltd", "plc" or "Services" ("Anglian Water Services" reads as Anglian Water).
     */
    public function companyName(): string
    {
        return self::shortCompanyName($this->company);
    }

    /**
     * A company as the feeds name it, without "Ltd", "plc" or "Services".
     */
    public static function shortCompanyName(string $company): string
    {
        return (string) preg_replace('/\s+(Ltd|Limited|plc|Services)\.?$/i', '', $company);
    }

    /**
     * "a Yorkshire Water storm overflow", "an Anglian Water storm overflow".
     */
    public function companyPhrase(): string
    {
        $company = $this->companyName();

        return (preg_match('/^[aeiou]/i', $company) === 1 ? 'an ' : 'a ')."{$company} storm overflow";
    }

    /**
     * "into the River Wharfe", "into Thornton Beck", "into Loch Gairloch": "the" only before a river. Null when it is
     * not known. Load the river first.
     */
    public function intoPhrase(): ?string
    {
        $into = $this->intoName();

        return $into === null ? null : 'into '.(preg_match('/^(River|Afon)\s/i', $into) === 1 ? 'the ' : '').$into;
    }

    /**
     * What the overflow discharges into, for lists: its river's name where it is on one, else the feed's receiving
     * watercourse, tidied. Load the river first.
     */
    public function intoName(): ?string
    {
        return $this->river->name ?? OverflowSiteName::tidy($this->receiving_watercourse);
    }

    public function isDischarging(): bool
    {
        return $this->status === OverflowStatus::Discharging;
    }

    /**
     * Whether the feed has not confirmed this monitor's status within SpotConditions::STALE_AFTER_HOURS, so its
     * status is only what it was at the last report.
     */
    public function isStale(): bool
    {
        return $this->source_updated_at === null
            || $this->source_updated_at->lessThan(now()->subHours(SpotConditions::STALE_AFTER_HOURS));
    }
}
