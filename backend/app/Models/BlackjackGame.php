<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlackjackGame extends Model
{
    protected $fillable = [
        'group_id',
        'user_id',
        'bet',
        'deck',
        'player_cards',
        'dealer_cards',
        'status',
        'outcome',
        'payout',
    ];

    protected function casts(): array
    {
        return [
            'deck' => 'array',
            'player_cards' => 'array',
            'dealer_cards' => 'array',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
