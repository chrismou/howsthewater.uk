<?php

namespace App\Models;

use App\Enums\Agency;
use App\Services\Geo\Coordinates;
use Database\Factories\RainfallStationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An Environment Agency or SEPA tipping bucket rain gauge. Spots link to the
 * nearest one, so rainfall is context for the spot's surroundings rather
 * than a catchment total.
 *
 * @property int $id
 * @property string $external_id Environment Agency station reference
 * @property Agency $network
 * @property string $label
 * @property string|null $grid_reference
 * @property float $latitude
 * @property float $longitude
 * @property string|null $measure_id EA measure notation for the 15 minute rainfall total
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\BathingWater> $bathingWaters
 * @property-read int|null $bathing_waters_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Lake> $lakes
 * @property-read int|null $lakes_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RainfallReading> $readings
 * @property-read int|null $readings_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Spot> $spots
 * @property-read int|null $spots_count
 * @method static \Database\Factories\RainfallStationFactory factory($count = null, $state = [])
 * @method static Builder<static>|RainfallStation inUse()
 * @method static Builder<static>|RainfallStation newModelQuery()
 * @method static Builder<static>|RainfallStation newQuery()
 * @method static Builder<static>|RainfallStation query()
 * @method static Builder<static>|RainfallStation whereCreatedAt($value)
 * @method static Builder<static>|RainfallStation whereExternalId($value)
 * @method static Builder<static>|RainfallStation whereGridReference($value)
 * @method static Builder<static>|RainfallStation whereId($value)
 * @method static Builder<static>|RainfallStation whereIsActive($value)
 * @method static Builder<static>|RainfallStation whereLabel($value)
 * @method static Builder<static>|RainfallStation whereLatitude($value)
 * @method static Builder<static>|RainfallStation whereLongitude($value)
 * @method static Builder<static>|RainfallStation whereMeasureId($value)
 * @method static Builder<static>|RainfallStation whereNetwork($value)
 * @method static Builder<static>|RainfallStation whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class RainfallStation extends Model
{
    /** @use HasFactory<RainfallStationFactory> */
    use HasFactory;

    /**
     * The gauge's name as it reads in a sentence ("the Otley gauge"), or
     * "nearby" for a gauge the agency gives no name.
     */
    public function nameInSentence(): string
    {
        return $this->label === self::UNNAMED_LABEL ? 'nearby' : $this->label;
    }

    /** The label we store when the agency gives a gauge no name, as it does for most EA rain gauges. */
    public const string UNNAMED_LABEL = 'Rainfall station';

    protected $fillable = [
        'external_id',
        'network',
        'label',
        'grid_reference',
        'latitude',
        'longitude',
        'measure_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'network' => Agency::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function distanceMetresFrom(float $latitude, float $longitude): int
    {
        return (int) round(Coordinates::distanceMetres($this->latitude, $this->longitude, $latitude, $longitude));
    }

    /** @return HasMany<RainfallReading, $this> */
    public function readings(): HasMany
    {
        return $this->hasMany(RainfallReading::class)->orderByDesc('measured_at');
    }

    /** @return HasMany<Spot, $this> */
    public function spots(): HasMany
    {
        return $this->hasMany(Spot::class);
    }

    /** @return HasMany<Lake, $this> */
    public function lakes(): HasMany
    {
        return $this->hasMany(Lake::class);
    }

    /** @return HasMany<BathingWater, $this> */
    public function bathingWaters(): HasMany
    {
        return $this->hasMany(BathingWater::class);
    }

    /**
     * Gauges linked to anything we show rainfall for.
     *
     * @param  Builder<RainfallStation>  $query
     * @return Builder<RainfallStation>
     */
    public function scopeInUse(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereHas('spots')->orWhereHas('lakes')->orWhereHas('bathingWaters'));
    }
}
