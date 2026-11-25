<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    protected $fillable = [
        'group_id',
        'user_id',
        'created_by',
        'reason',
        'evidence_url',
        'status',
        'vote_id',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function accused(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function accuser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class);
    }
}
