<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlackjackQueueEntry extends Model
{
    protected $fillable = [
        'lobby_id',
        'user_id',
    ];

    public function lobby(): BelongsTo
    {
        return $this->belongsTo(BlackjackLobby::class, 'lobby_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
