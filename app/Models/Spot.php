<?php

namespace App\Models;

use Database\Factories\SpotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $river_id
 * @property int|null $gauge_station_id
 * @property int|null $rainfall_station_id
 * @property Carbon|null $rain_gauges_searched_at
 * @property Carbon|null $flood_areas_searched_at
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property float $latitude
 * @property float $longitude
 * @property int|null $river_metres Distance along river centreline from source
 * @property bool $is_published
 * @property bool $is_featured Shown as a suggestion on the home page
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, \App\Models\FloodArea> $floodAreas
 * @property-read int|null $flood_areas_count
 * @property-read \App\Models\GaugeStation|null $gaugeStation
 * @property-read \App\Models\RainfallStation|null $rainfallStation
 * @property-read \App\Models\River $river
 * @property-read \App\Models\ShareImage|null $shareImage
 * @method static \Database\Factories\SpotFactory factory($count = null, $state = [])
 * @method static Builder<static>|Spot newModelQuery()
 * @method static Builder<static>|Spot newQuery()
 * @method static Builder<static>|Spot onMainRiver()
 * @method static Builder<static>|Spot published()
 * @method static Builder<static>|Spot query()
 * @method static Builder<static>|Spot whereCreatedAt($value)
 * @method static Builder<static>|Spot whereDescription($value)
 * @method static Builder<static>|Spot whereFloodAreasSearchedAt($value)
 * @method static Builder<static>|Spot whereGaugeStationId($value)
 * @method static Builder<static>|Spot whereId($value)
 * @method static Builder<static>|Spot whereIsFeatured($value)
 * @method static Builder<static>|Spot whereIsPublished($value)
 * @method static Builder<static>|Spot whereLatitude($value)
 * @method static Builder<static>|Spot whereLongitude($value)
 * @method static Builder<static>|Spot whereName($value)
 * @method static Builder<static>|Spot whereRainGaugesSearchedAt($value)
 * @method static Builder<static>|Spot whereRainfallStationId($value)
 * @method static Builder<static>|Spot whereRiverId($value)
 * @method static Builder<static>|Spot whereRiverMetres($value)
 * @method static Builder<static>|Spot whereSlug($value)
 * @method static Builder<static>|Spot whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class Spot extends Model
{
    /** @use HasFactory<SpotFactory> */
    use HasFactory;

    protected $fillable = [
        'river_id',
        'gauge_station_id',
        'rainfall_station_id',
        'rain_gauges_searched_at',
        'flood_areas_searched_at',
        'name',
        'slug',
        'description',
        'latitude',
        'longitude',
        'river_metres',
        'is_published',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'rain_gauges_searched_at' => 'datetime',
            'flood_areas_searched_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<River, $this> */
    public function river(): BelongsTo
    {
        return $this->belongsTo(River::class);
    }

    /** @return BelongsTo<GaugeStation, $this> */
    public function gaugeStation(): BelongsTo
    {
        return $this->belongsTo(GaugeStation::class);
    }

    /** @return BelongsTo<RainfallStation, $this> */
    public function rainfallStation(): BelongsTo
    {
        return $this->belongsTo(RainfallStation::class);
    }

    /** @return BelongsToMany<FloodArea, $this> */
    public function floodAreas(): BelongsToMany
    {
        return $this->belongsToMany(FloodArea::class);
    }

    /**
     * Spots on main rivers only. Tributaries have no pages, so spots on
     * them are never linked to or served.
     *
     * @param  Builder<Spot>  $query
     * @return Builder<Spot>
     */
    public function scopeOnMainRiver(Builder $query): Builder
    {
        return $query->whereHas('river', fn (Builder $river) => $river->whereNull('parent_river_id'));
    }

    /**
     * @param  Builder<Spot>  $query
     * @return Builder<Spot>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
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
