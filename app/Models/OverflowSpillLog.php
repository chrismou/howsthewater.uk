<?php

namespace App\Models;

use App\Enums\SpillLogSource;
use Database\Factories\OverflowSpillLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One published spill log as last read: an Environment Agency start/stop file (one company's year) or a Stream log
 * service. Its spills are the spill_events that point at it, and its covered period tells pages which months the
 * company has published.
 *
 * @property int $id
 * @property SpillLogSource $source
 * @property string $key
 * @property string $name
 * @property string|null $company
 * @property int|null $year
 * @property string|null $fingerprint
 * @property Carbon|null $covers_from
 * @property Carbon|null $covers_until
 * @property int $spills
 * @property int $unmatched
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SpillEvent> $spillEvents
 * @property-read int|null $spill_events_count
 * @method static \Database\Factories\OverflowSpillLogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereCompany($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereCoversFrom($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereCoversUntil($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereFingerprint($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereReadAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereSource($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereSpills($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereUnmatched($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OverflowSpillLog whereYear($value)
 * @mixin \Eloquent
 */
class OverflowSpillLog extends Model
{
    /** @use HasFactory<OverflowSpillLogFactory> */
    use HasFactory;

    protected $fillable = [
        'source',
        'key',
        'name',
        'company',
        'year',
        'fingerprint',
        'covers_from',
        'covers_until',
        'spills',
        'unmatched',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'source' => SpillLogSource::class,
            'year' => 'integer',
            'covers_from' => 'datetime',
            'covers_until' => 'datetime',
            'spills' => 'integer',
            'unmatched' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    /** @return HasMany<SpillEvent, $this> */
    public function spillEvents(): HasMany
    {
        return $this->hasMany(SpillEvent::class);
    }
}
