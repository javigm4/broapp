<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialGameNightAction extends Model
{
    protected $fillable = ['social_game_id', 'day_number', 'actor_id', 'target_id'];

    public function game(): BelongsTo
    {
        return $this->belongsTo(SocialGame::class, 'social_game_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
