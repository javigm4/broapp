<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'avatar_url',
        'theme_color',
        'wallpaper_url',
        'created_by',
        'super_admin_id',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The "supreme admin" — starts out as the group's creator, but ownership
     * transfers when they leave (see GroupMemberController::destroy) to the
     * first admin they personally promoted, so it can drift from `creator`.
     */
    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'super_admin_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->using(GroupMember::class)
            ->withPivot('role', 'nickname', 'karma_points', 'joined_at')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function invite(): HasOne
    {
        return $this->hasOne(GroupInvite::class);
    }

    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function photoChainChallenges(): HasMany
    {
        return $this->hasMany(PhotoChainChallenge::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(GroupContract::class);
    }

    public function lostItems(): HasMany
    {
        return $this->hasMany(LostItem::class);
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class);
    }

    public function albumPhotos(): HasMany
    {
        return $this->hasMany(AlbumPhoto::class);
    }

    public function albumTrades(): HasMany
    {
        return $this->hasMany(AlbumTrade::class);
    }

    public function flashes(): HasMany
    {
        return $this->hasMany(Flash::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function socialGames(): HasMany
    {
        return $this->hasMany(SocialGame::class);
    }
}
