<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One conversation of the visitor help chat on the public pages (App\Services\HelpChat).
 * No name, email or IP address is kept; staff read them in Community → Help chats.
 *
 * @property int $id
 * @property string $token
 * @property string|null $page
 * @property string|null $first_message
 * @property int $messages_count
 * @property Carbon|null $last_message_at
 * @property Carbon|null $created_at
 */
class HelpChat extends Model
{
    /** Conversations are deleted after this many months (stats:refresh). */
    public const KEEP_MONTHS = 12;

    protected $fillable = ['token', 'page', 'first_message', 'messages_count', 'last_message_at'];

    protected function casts(): array
    {
        return ['messages_count' => 'integer', 'last_message_at' => 'datetime'];
    }

    /** @return HasMany<HelpChatMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(HelpChatMessage::class)->orderBy('id');
    }

    /** Deletes conversations older than KEEP_MONTHS; returns how many. */
    public static function prune(): int
    {
        return self::query()->where('created_at', '<', now()->subMonths(self::KEEP_MONTHS))->delete();
    }
}
