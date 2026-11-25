<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks the closest proximity band an (unordered) pair of group members has
 * already been notified about, so a steady stream of location pings doesn't
 * re-fire the same alert. user_low_id/user_high_id is the pair's user ids
 * sorted ascending — see ProximityService, which is the only writer.
 */
class ProximityState extends Model
{
    protected $fillable = [
        'group_id',
        'user_low_id',
        'user_high_id',
        'band',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
