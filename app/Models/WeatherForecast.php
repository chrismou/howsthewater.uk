<?php

namespace App\Models;

use Database\Factories\WeatherForecastFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Open-Meteo's forecast for one grid cell (see WeatherCell), shared by every
 * spot, beach and lake inside it: 24 hours from when it was read, and the
 * highest UV index by date. forecast_at is the first of those hours.
 *
 * @property int $id
 * @property string $cell_key
 * @property float $latitude
 * @property float $longitude
 * @property array<array-key, mixed> $data
 * @property Carbon $forecast_at
 * @property Carbon $fetched_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @method static \Database\Factories\WeatherForecastFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereCellKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereData($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereFetchedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereForecastAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereLatitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereLongitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WeatherForecast whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class WeatherForecast extends Model
{
    /** @use HasFactory<WeatherForecastFactory> */
    use HasFactory;

    protected $fillable = [
        'cell_key',
        'latitude',
        'longitude',
        'data',
        'forecast_at',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'data' => 'array',
            'forecast_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }
}
