<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One visitor on one day (App\Http\Middleware\RecordVisit). No IP address is stored. */
class SiteVisit extends Model
{
    /** Older rows are deleted by stats:refresh. */
    public const KEEP_MONTHS = 13;

    protected $fillable = ['visited_on', 'visitor', 'country', 'source', 'referrer_host', 'utm_campaign', 'landing_path', 'device', 'user_id'];

    protected function casts(): array
    {
        return ['visited_on' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function prune(): int
    {
        return self::query()->where('visited_on', '<', now()->subMonths(self::KEEP_MONTHS)->toDateString())->delete();
    }
}
