<?php

namespace App\Models;

use App\Enums\FloodSeverity;
use Database\Factories\FloodWarningFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A flood alert or warning currently in force for a flood area.
 *
 * @property int $id
 * @property int $flood_area_id
 * @property FloodSeverity $severity_level 1 severe flood warning, 2 flood warning, 3 flood alert
 * @property string|null $message
 * @property Carbon|null $raised_at
 * @property Carbon|null $message_changed_at
 * @property Carbon $checked_at Last poll that saw this warning in force
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Models\FloodArea $floodArea
 * @method static \Database\Factories\FloodWarningFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereCheckedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereFloodAreaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereMessageChangedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereRaisedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereSeverityLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FloodWarning whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class FloodWarning extends Model
{
    /** @use HasFactory<FloodWarningFactory> */
    use HasFactory;

    protected $fillable = [
        'flood_area_id',
        'severity_level',
        'message',
        'raised_at',
        'message_changed_at',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'severity_level' => FloodSeverity::class,
            'raised_at' => 'datetime',
            'message_changed_at' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FloodArea, $this> */
    public function floodArea(): BelongsTo
    {
        return $this->belongsTo(FloodArea::class);
    }
}
