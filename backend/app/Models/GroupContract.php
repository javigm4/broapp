<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupContract extends Model
{
    protected $fillable = ['group_id', 'updated_by', 'body', 'version'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(GroupContractAcceptance::class, 'group_id', 'group_id');
    }
}
