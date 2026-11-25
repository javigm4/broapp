<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'group_id',
        'reporter_id',
        'reported_user_id',
        'reportable_type',
        'reportable_id',
        'reason',
        'status',
    ];

    protected $attributes = ['status' => 'pending'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /** Deleting the content it was about makes a pending report moot — keeps the admin queue from filling with reports for things that are already gone. */
    public static function markReviewedFor(string $reportableType, int $reportableId): void
    {
        static::where('reportable_type', $reportableType)
            ->where('reportable_id', $reportableId)
            ->where('status', 'pending')
            ->update(['status' => 'reviewed']);
    }
}
