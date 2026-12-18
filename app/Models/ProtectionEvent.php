<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A suspicious action a student took on a protected page (useContentProtection):
 * the admin sees them in Users and billing → Content protection log.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string|null $page
 * @property Carbon|null $created_at
 */
class ProtectionEvent extends Model
{
    public const UPDATED_AT = null;

    /** @var array<string, string> Event type => label. */
    public const TYPES = [
        'printscreen' => 'Print Screen pressed',
        'capture_shortcut' => 'Screenshot shortcut',
        'devtools' => 'Developer tools opened',
        'focus_loss' => 'Left the page repeatedly',
        'print' => 'Tried to print',
        // Logged by the server (WatchContentReads), never accepted from the browser.
        'scraping' => 'Too many pages opened (paused)',
    ];

    /** Types the browser may report (POST /protection/events). */
    public const BROWSER_TYPES = ['printscreen', 'capture_shortcut', 'devtools', 'focus_loss', 'print'];

    protected $fillable = ['user_id', 'type', 'page'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
