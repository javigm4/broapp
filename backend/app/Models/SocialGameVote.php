<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialGameVote extends Model
{
    protected $fillable = ['social_game_id', 'day_number', 'voter_id', 'target_id'];

    public function game(): BelongsTo
    {
        return $this->belongsTo(SocialGame::class, 'social_game_id');
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voter_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
