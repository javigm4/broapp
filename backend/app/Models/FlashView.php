<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'flash_id',
        'user_id',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    public function flash(): BelongsTo
    {
        return $this->belongsTo(Flash::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
