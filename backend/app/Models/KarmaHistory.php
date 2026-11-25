<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One frozen ranking row — a member's final karma total and rank for one past month, written once by the karma:reset-monthly command just before it zeroes everyone's live balance. */
class KarmaHistory extends Model
{
    // Eloquent's default pluralization would guess 'karma_histories' ("history" -> "histories") — the migration names it 'karma_history' instead.
    protected $table = 'karma_history';

    protected $fillable = [
        'group_id',
        'user_id',
        'period',
        'karma_points',
        'rank',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
