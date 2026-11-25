<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialGamePlayer extends Model
{
    protected $fillable = ['social_game_id', 'user_id', 'role', 'alive'];

    protected function casts(): array
    {
        return ['alive' => 'boolean'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(SocialGame::class, 'social_game_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
