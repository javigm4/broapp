<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vote extends Model
{
    protected $fillable = [
        'group_id',
        'created_by',
        'question',
        'options',
        'type',
        'context_type',
        'context_id',
        'expires_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'expires_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(VoteResponse::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Tally responses per option index.
     *
     * @return array<int, int>
     */
    public function tally(): array
    {
        $counts = array_fill(0, count($this->options), 0);

        foreach ($this->responses as $response) {
            $counts[$response->option_index] = ($counts[$response->option_index] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * Index of the option with the most votes, or null if there are no
     * responses yet or it's a tie.
     */
    public function winningOptionIndex(): ?int
    {
        $tally = $this->tally();
        $max = max($tally);

        if ($max === 0) {
            return null;
        }

        $winners = array_keys($tally, $max);

        return count($winners) === 1 ? $winners[0] : null;
    }

    /**
     * Resolved lazily on read (no scheduler yet) once a vote expires. A
     * fine-appeal vote applies its outcome to the linked Fine: option 0
     * ("Mantener la multa") upholds it, option 1 ("Anular la multa") voids
     * it. A tie/no-votes leaves the fine as "apelada" for now.
     */
    public function resolveIfNeeded(): void
    {
        if ($this->resolved_at !== null || ! $this->isExpired()) {
            return;
        }

        $winner = $this->winningOptionIndex();
        $this->update(['resolved_at' => now()]);

        if ($this->context_type === 'fine_appeal' && $winner !== null) {
            Fine::where('id', $this->context_id)->first()?->update([
                'status' => $winner === 0 ? 'aceptada' : 'anulada',
            ]);
        }
    }
}
