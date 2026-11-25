<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counter extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'created_by',
        'subject_user_id',
        'name',
        'type',
        'target_at',
        'finished_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'target_at' => 'datetime',
            'finished_notified_at' => 'datetime',
        ];
    }

    public function isCountdown(): bool
    {
        return $this->target_at !== null;
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CounterEntry::class);
    }

    public function total(): int
    {
        return (int) $this->entries()->sum('amount');
    }

    /**
     * Consecutive days (up to today or yesterday) with at least one entry.
     * Resets to 0 once a day is missed.
     */
    public function currentStreak(): int
    {
        $days = $this->entries()
            ->selectRaw('DATE(created_at) as day')
            ->distinct()
            ->pluck('day')
            ->map(fn ($day) => \Illuminate\Support\Carbon::parse($day)->startOfDay())
            ->sortDesc()
            ->values();

        if ($days->isEmpty()) {
            return 0;
        }

        $today = \Illuminate\Support\Carbon::today();
        $mostRecent = $days->first();

        if (! $mostRecent->equalTo($today) && ! $mostRecent->equalTo($today->copy()->subDay())) {
            return 0;
        }

        $streak = 1;
        $expected = $mostRecent->copy()->subDay();

        for ($i = 1; $i < $days->count(); $i++) {
            if ($days[$i]->equalTo($expected)) {
                $streak++;
                $expected = $expected->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }
}
