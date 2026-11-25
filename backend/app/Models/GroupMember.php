<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class GroupMember extends Pivot
{
    public $incrementing = true;

    protected $table = 'group_members';

    protected $fillable = [
        'group_id',
        'user_id',
        'role',
        'promoted_by',
        'promoted_at',
        'nickname',
        'karma_points',
        'album_completed_at',
        'free_pack_claimed_at',
        'hide_wallpaper',
        'share_location',
        'last_latitude',
        'last_longitude',
        'location_updated_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'promoted_at' => 'datetime',
            'hide_wallpaper' => 'boolean',
            'share_location' => 'boolean',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'location_updated_at' => 'datetime',
            'karma_points' => 'integer',
            'album_completed_at' => 'datetime',
            'free_pack_claimed_at' => 'datetime',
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

    public function promotedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'promoted_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->group->super_admin_id === $this->user_id;
    }
}
