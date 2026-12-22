<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A browser a student signed in on (App\Services\DeviceGuard). The cookie's token is kept only as a hash. */
class UserDevice extends Model
{
    public const KEEP_MONTHS = 13;

    protected $fillable = ['user_id', 'token_hash', 'name', 'country', 'last_seen_at', 'removed_at', 'removed_by'];

    protected $hidden = ['token_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<UserDevice>  $query
     * @return Builder<UserDevice>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('removed_at');
    }
}
