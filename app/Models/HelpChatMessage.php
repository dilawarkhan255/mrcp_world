<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message of a help chat: the visitor's ("user") or the assistant's.
 *
 * @property int $id
 * @property int $help_chat_id
 * @property string $role
 * @property string $content
 * @property Carbon|null $created_at
 */
class HelpChatMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['help_chat_id', 'role', 'content'];

    /** @return BelongsTo<HelpChat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(HelpChat::class, 'help_chat_id');
    }
}
