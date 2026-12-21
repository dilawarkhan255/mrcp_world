<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The free days a student got because a friend paid after signing up with their link. */
class ReferralReward extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['referrer_id', 'friend_id', 'subscription_id', 'days'];

    /** @return BelongsTo<User, $this> */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }
}
