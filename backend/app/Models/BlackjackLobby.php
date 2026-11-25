<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlackjackLobby extends Model
{
    protected $fillable = [
        'group_id',
        'active_user_id',
        'turn_deadline',
    ];

    protected function casts(): array
    {
        return [
            'turn_deadline' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function activeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'active_user_id');
    }

    public function queueEntries(): HasMany
    {
        return $this->hasMany(BlackjackQueueEntry::class, 'lobby_id');
    }
}
