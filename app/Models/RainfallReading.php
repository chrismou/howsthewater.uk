<?php

namespace App\Models;

use Database\Factories\RainfallReadingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $rainfall_station_id
 * @property Carbon $measured_at End of the 15 minute period the total covers
 * @property float $millimetres
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Models\RainfallStation $rainfallStation
 * @method static \Database\Factories\RainfallReadingFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereMeasuredAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereMillimetres($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereRainfallStationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RainfallReading whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class RainfallReading extends Model
{
    /** @use HasFactory<RainfallReadingFactory> */
    use HasFactory;

    protected $fillable = [
        'rainfall_station_id',
        'measured_at',
        'millimetres',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'millimetres' => 'float',
        ];
    }

    /** @return BelongsTo<RainfallStation, $this> */
    public function rainfallStation(): BelongsTo
    {
        return $this->belongsTo(RainfallStation::class);
    }
}
