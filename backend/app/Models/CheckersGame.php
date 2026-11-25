<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckersGame extends Model
{
    protected $fillable = [
        'group_id',
        'player1_id',
        'player2_id',
        'vs_ai',
        'status',
        'board',
        'turn',
        'turn_deadline',
        'must_continue_from',
        'winner_id',
        'moves_made',
    ];

    protected function casts(): array
    {
        return [
            'board' => 'array',
            'must_continue_from' => 'array',
            'vs_ai' => 'boolean',
            'turn_deadline' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function player1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }
}
