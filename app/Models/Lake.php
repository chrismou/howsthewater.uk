<?php

namespace App\Models;

use Database\Factories\LakeFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * A lake or pond seeded per region. Its designated bathing water sites,
 * level gauge and nearby overflows make up its page.
 *
 * @property int $id
 * @property int $region_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property float $latitude
 * @property float $longitude
 * @property string|null $gauge_reference EA flood monitoring station reference for the lake level
 * @property int|null $gauge_station_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $rainfall_station_id
 * @property Carbon|null $rain_gauges_searched_at
 * @property-read Collection<int, \App\Models\BathingWater> $bathingWaters
 * @property-read int|null $bathing_waters_count
 * @property-read \App\Models\GaugeStation|null $gaugeStation
 * @property-read \App\Models\RainfallStation|null $rainfallStation
 * @property-read \App\Models\Region $region
 * @property-read \App\Models\ShareImage|null $shareImage
 * @method static \Database\Factories\LakeFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereGaugeReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereGaugeStationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereLatitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereLongitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereRainGaugesSearchedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereRainfallStationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereRegionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Lake whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class Lake extends Model
{
    /** @use HasFactory<LakeFactory> */
    use HasFactory;

    protected $fillable = [
        'region_id',
        'name',
        'slug',
        'description',
        'latitude',
        'longitude',
        'gauge_reference',
        'gauge_station_id',
        'rainfall_station_id',
        'rain_gauges_searched_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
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

    /** @return HasMany<BathingWater, $this> */
    public function bathingWaters(): HasMany
    {
        return $this->hasMany(BathingWater::class)->orderBy('name');
    }

    /**
     * Whether a bathing water's name refers to this lake, e.g.
     * "Windermere, Fellfoot" or "Hampstead Heath (Mixed Pond)".
     */
    public function matchesBathingWaterName(string $name): bool
    {
        return str_starts_with(mb_strtolower($name), mb_strtolower($this->matchName()));
    }

    /**
     * The part of the lake's name bathing water names start with.
     */
    private function matchName(): string
    {
        return (string) preg_replace('/ Ponds$/', '', $this->name);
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
