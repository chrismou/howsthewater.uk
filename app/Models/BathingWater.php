<?php

namespace App\Models;

use App\Enums\Agency;
use App\Enums\BathingWaterClassification;
use App\Enums\BathingWaterKind;
use App\Enums\PollutionRisk;
use Database\Factories\BathingWaterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * An Environment Agency designated bathing water. Beaches have their own
 * pages; lake and river sites show on their lake or spot.
 *
 * @property int $id
 * @property string $eubwid EA bathing water identifier (eubwidNotation)
 * @property Agency $agency
 * @property string $sampling_point EA sampling point notation
 * @property int|null $region_id
 * @property int|null $lake_id
 * @property int|null $spot_id
 * @property BathingWaterKind $kind coastal, estuary, lake or river
 * @property string $name
 * @property string $slug
 * @property string|null $district
 * @property string|null $sewerage_undertaker
 * @property float $latitude
 * @property float $longitude
 * @property string|null $description
 * @property string|null $profile_url
 * @property BathingWaterClassification|null $classification
 * @property int|null $classification_year
 * @property PollutionRisk|null $risk_level Latest pollution risk forecast: normal or increased
 * @property Carbon|null $risk_expires_at
 * @property bool $affected_by_heavy_rain
 * @property Carbon|null $season_starts_on
 * @property Carbon|null $season_ends_on
 * @property Carbon|null $history_fetched_at
 * @property Carbon|null $samples_checked_at Last read of the SEPA results page
 * @property Carbon|null $samples_retry_at After a failed read, when the SEPA results page may be read again
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $rainfall_station_id
 * @property Carbon|null $rain_gauges_searched_at
 * @property-read Collection<int, \App\Models\BathingWaterClassificationRecord> $classifications
 * @property-read int|null $classifications_count
 * @property-read \App\Models\Lake|null $lake
 * @property-read \App\Models\RainfallStation|null $rainfallStation
 * @property-read \App\Models\Region|null $region
 * @property-read Collection<int, \App\Models\BathingWaterSample> $samples
 * @property-read int|null $samples_count
 * @property-read \App\Models\ShareImage|null $shareImage
 * @property-read \App\Models\Spot|null $spot
 * @method static Builder<static>|BathingWater beaches()
 * @method static \Database\Factories\BathingWaterFactory factory($count = null, $state = [])
 * @method static Builder<static>|BathingWater newModelQuery()
 * @method static Builder<static>|BathingWater newQuery()
 * @method static Builder<static>|BathingWater query()
 * @method static Builder<static>|BathingWater whereAffectedByHeavyRain($value)
 * @method static Builder<static>|BathingWater whereAgency($value)
 * @method static Builder<static>|BathingWater whereClassification($value)
 * @method static Builder<static>|BathingWater whereClassificationYear($value)
 * @method static Builder<static>|BathingWater whereCreatedAt($value)
 * @method static Builder<static>|BathingWater whereDescription($value)
 * @method static Builder<static>|BathingWater whereDistrict($value)
 * @method static Builder<static>|BathingWater whereEubwid($value)
 * @method static Builder<static>|BathingWater whereHistoryFetchedAt($value)
 * @method static Builder<static>|BathingWater whereId($value)
 * @method static Builder<static>|BathingWater whereKind($value)
 * @method static Builder<static>|BathingWater whereLakeId($value)
 * @method static Builder<static>|BathingWater whereLatitude($value)
 * @method static Builder<static>|BathingWater whereLongitude($value)
 * @method static Builder<static>|BathingWater whereName($value)
 * @method static Builder<static>|BathingWater whereProfileUrl($value)
 * @method static Builder<static>|BathingWater whereRainGaugesSearchedAt($value)
 * @method static Builder<static>|BathingWater whereRainfallStationId($value)
 * @method static Builder<static>|BathingWater whereRegionId($value)
 * @method static Builder<static>|BathingWater whereRiskExpiresAt($value)
 * @method static Builder<static>|BathingWater whereRiskLevel($value)
 * @method static Builder<static>|BathingWater whereSamplesCheckedAt($value)
 * @method static Builder<static>|BathingWater whereSamplesRetryAt($value)
 * @method static Builder<static>|BathingWater whereSamplingPoint($value)
 * @method static Builder<static>|BathingWater whereSeasonEndsOn($value)
 * @method static Builder<static>|BathingWater whereSeasonStartsOn($value)
 * @method static Builder<static>|BathingWater whereSewerageUndertaker($value)
 * @method static Builder<static>|BathingWater whereSlug($value)
 * @method static Builder<static>|BathingWater whereSpotId($value)
 * @method static Builder<static>|BathingWater whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class BathingWater extends Model
{
    /** @use HasFactory<BathingWaterFactory> */
    use HasFactory;

    protected $fillable = [
        'eubwid',
        'agency',
        'sampling_point',
        'region_id',
        'lake_id',
        'spot_id',
        'kind',
        'name',
        'slug',
        'district',
        'sewerage_undertaker',
        'latitude',
        'longitude',
        'description',
        'profile_url',
        'classification',
        'classification_year',
        'risk_level',
        'risk_expires_at',
        'affected_by_heavy_rain',
        'season_starts_on',
        'season_ends_on',
        'history_fetched_at',
        'samples_checked_at',
        'samples_retry_at',
        'rainfall_station_id',
        'rain_gauges_searched_at',
    ];

    protected function casts(): array
    {
        return [
            'agency' => Agency::class,
            'kind' => BathingWaterKind::class,
            'classification' => BathingWaterClassification::class,
            'risk_level' => PollutionRisk::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'risk_expires_at' => 'datetime',
            'affected_by_heavy_rain' => 'boolean',
            'season_starts_on' => 'date',
            'season_ends_on' => 'date',
            'history_fetched_at' => 'datetime',
            'samples_checked_at' => 'datetime',
            'samples_retry_at' => 'datetime',
            'rain_gauges_searched_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<Lake, $this> */
    public function lake(): BelongsTo
    {
        return $this->belongsTo(Lake::class);
    }

    /** @return BelongsTo<Spot, $this> */
    public function spot(): BelongsTo
    {
        return $this->belongsTo(Spot::class);
    }

    /** @return BelongsTo<RainfallStation, $this> */
    public function rainfallStation(): BelongsTo
    {
        return $this->belongsTo(RainfallStation::class);
    }

    /** @return HasMany<BathingWaterSample, $this> */
    public function samples(): HasMany
    {
        return $this->hasMany(BathingWaterSample::class)->orderByDesc('sampled_at');
    }

    /** @return HasMany<BathingWaterClassificationRecord, $this> */
    public function classifications(): HasMany
    {
        return $this->hasMany(BathingWaterClassificationRecord::class)->orderByDesc('year');
    }

    /**
     * Coastal and estuary bathing waters, which get their own pages.
     *
     * @param  Builder<BathingWater>  $query
     * @return Builder<BathingWater>
     */
    public function scopeBeaches(Builder $query): Builder
    {
        return $query->whereIn('kind', [BathingWaterKind::Coastal->value, BathingWaterKind::Estuary->value]);
    }

    /**
     * The name as people search for a beach: "Formby beach", but never
     * "Robin Hood's Bay beach" or "Walney West Shore beach".
     */
    public function beachSearchName(): string
    {
        return preg_match('/\b(beach|bay|sands?|shore)$/i', $this->name) === 1 ? $this->name : $this->name.' beach';
    }

    /**
     * Whether today falls in the bathing season, when the EA samples weekly
     * and publishes daily pollution risk forecasts. The season dates are UK
     * calendar dates, so today is taken in UK time, not UTC.
     */
    public function isInSeason(?Carbon $on = null): bool
    {
        if ($this->season_starts_on === null || $this->season_ends_on === null) {
            return false;
        }

        $today = ($on ?? now())->copy()->timezone(config('app.display_timezone', 'Europe/London'))->toDateString();

        return $today >= $this->season_starts_on->toDateString() && $today <= $this->season_ends_on->toDateString();
    }

    /**
     * The card social sites show when this page is shared, once GenerateShareImages has drawn it.
     *
     * @return MorphOne<ShareImage, $this>
     */
    public function shareImage(): MorphOne
    {
        return $this->morphOne(ShareImage::class, 'shareable');
    }
}
