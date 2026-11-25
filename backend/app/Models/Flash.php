<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flash extends Model
{
    protected $fillable = [
        'group_id',
        'user_id',
        'image_url',
        'caption',
        'expires_at',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(FlashView::class);
    }
}
