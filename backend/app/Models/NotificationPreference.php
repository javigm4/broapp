<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    /**
     * Event types a user can opt in/out of. Absence of a row for a given
     * (user_id, event_type) pair means "enabled" — we only store overrides.
     */
    public const TYPES = [
        'post.created',
        'post.commented',
        'post.liked',
        'counter.entry_logged',
        'counter.countdown_finished',
        'group.member_joined',
        'proximity.alert',
        'vote.created',
        'group.contract_updated',
        'challenge.created',
        'challenge.completed',
        'lost_item.reported',
        'album.pack_opened',
        'album.completed',
        'album.photo_added',
        'streak.at_risk',
        'album.free_pack_ready',
        'engagement.inactive',
    ];

    protected $fillable = [
        'user_id',
        'event_type',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
