<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostItem extends Model
{
    use HasFactory;

    // Eloquent's in-memory default — the DB column also defaults to this, but
    // without this the model returned right after create() would report
    // status as null until the row is re-fetched.
    protected $attributes = ['status' => 'perdido'];

    protected $fillable = [
        'group_id',
        'reported_by',
        'title',
        'description',
        'status',
        'recovered_by',
        'recovered_at',
    ];

    protected function casts(): array
    {
        return ['recovered_at' => 'datetime'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function recoverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recovered_by');
    }
}
