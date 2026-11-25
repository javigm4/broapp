<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialGame extends Model
{
    protected $fillable = [
        'group_id',
        'created_by',
        'mode',
        'status',
        'day_number',
        'winner',
        'last_death_id',
        'last_eliminated_id',
        'last_eliminated_role',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lastDeath(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_death_id');
    }

    public function lastEliminated(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_eliminated_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(SocialGamePlayer::class);
    }

    public function nightActions(): HasMany
    {
        return $this->hasMany(SocialGameNightAction::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(SocialGameVote::class);
    }
}
