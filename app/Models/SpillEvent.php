<?php

namespace App\Models;

use Database\Factories\SpillEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $overflow_monitor_id
 * @property int|null $overflow_spill_log_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Models\OverflowMonitor $overflowMonitor
 * @method static \Database\Factories\SpillEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereOverflowMonitorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereOverflowSpillLogId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SpillEvent whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class SpillEvent extends Model
{
    /** @use HasFactory<SpillEventFactory> */
    use HasFactory;

    protected $fillable = [
        'overflow_monitor_id',
        'overflow_spill_log_id',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<OverflowMonitor, $this> */
    public function overflowMonitor(): BelongsTo
    {
        return $this->belongsTo(OverflowMonitor::class);
    }

    /**
     * Whether the spill was imported from the company's published log rather than recorded from its live feed.
     */
    public function isFromPublishedLog(): bool
    {
        return $this->overflow_spill_log_id !== null;
    }

    public function isOngoing(): bool
    {
        return $this->ended_at === null;
    }

    public function durationMinutes(?Carbon $asOf = null): int
    {
        $end = $this->ended_at ?? ($asOf ?? now());

        return (int) $this->started_at->diffInMinutes($end);
    }

    /**
     * How long the spill lasted (or has lasted so far), e.g. "under 1 min",
     * "20 min", "6 h 10 min" or "2 days 3 h".
     */
    public function durationLabel(?Carbon $asOf = null): string
    {
        return self::labelForMinutes($this->durationMinutes($asOf));
    }

    /**
     * A duration in minutes in the same words as durationLabel().
     */
    public static function labelForMinutes(int $minutes): string
    {
        if ($minutes < 1) {
            return 'under 1 min';
        }

        if ($minutes < 60) {
            return "{$minutes} min";
        }

        if ($minutes < 24 * 60) {
            return sprintf('%d h %d min', intdiv($minutes, 60), $minutes % 60);
        }

        $days = intdiv($minutes, 24 * 60);

        return sprintf('%d %s %d h', $days, $days === 1 ? 'day' : 'days', intdiv($minutes % (24 * 60), 60));
    }
}
