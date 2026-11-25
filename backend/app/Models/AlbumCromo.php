<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One user's copy count of one AlbumPhoto within a group — 0 means "never pulled it". */
class AlbumCromo extends Model
{
    protected $fillable = ['group_id', 'user_id', 'album_photo_id', 'count'];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(AlbumPhoto::class, 'album_photo_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
