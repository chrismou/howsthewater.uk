<?php

namespace App\Models;

use App\Enums\FloodSeverity;
use Database\Factories\FloodWarningEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A flood alert or warning as it was in force for one area at one severity,
 * kept after it is lifted so the history builds up.
 *
 * @property int $id
 * @property int $flood_area_id
 * @property FloodSeverity $severity_level 1 severe flood warning, 2 flood warning, 3 flood alert
 * @property Carbon $started_at When the EA raised the area to this severity
 * @property Carbon|null $ended_at When it was lifted or changed severity; null while in force
 * @property Carbon $last_seen_at Last poll that saw it in force
 * @property string|null $message The latest message the EA published for it
 * @property Carbon|null $message_changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Models\FloodArea $floodArea
 * @method static \Database\Factories\FloodWarningEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereFloodAreaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereLastSeenAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereMessageChangedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereSeverityLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarningEvent whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class FloodWarningEvent extends Model
{
    /** @use HasFactory<FloodWarningEventFactory> */
    use HasFactory;

    protected $fillable = [
        'flood_area_id',
        'severity_level',
        'started_at',
        'ended_at',
        'last_seen_at',
        'message',
        'message_changed_at',
    ];

    protected function casts(): array
    {
        return [
            'severity_level' => FloodSeverity::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'message_changed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FloodArea, $this> */
    public function floodArea(): BelongsTo
    {
        return $this->belongsTo(FloodArea::class);
    }

    public function isOngoing(): bool
    {
        return $this->ended_at === null;
    }
}
