<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlbumTrade extends Model
{
    protected $fillable = [
        'group_id',
        'from_user_id',
        'to_user_id',
        'offered_photo_id',
        'requested_photo_id',
        'status',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function offeredPhoto(): BelongsTo
    {
        return $this->belongsTo(AlbumPhoto::class, 'offered_photo_id');
    }

    public function requestedPhoto(): BelongsTo
    {
        return $this->belongsTo(AlbumPhoto::class, 'requested_photo_id');
    }
}
