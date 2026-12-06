<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One signed Stripe webhook event and what the app did with it (StripeWebhookController). */
class StripeEvent extends Model
{
    public const STATUS_PROCESSED = 'processed';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    /** @var list<string> */
    protected $fillable = ['event_id', 'type', 'object_id', 'status', 'message', 'attempts'];

    /** Record an event; Stripe retries a failed one with the same id, so a retry updates the row. */
    public static function record(string $eventId, string $type, ?string $objectId, string $status, ?string $message = null): void
    {
        $event = self::firstOrNew(['event_id' => $eventId]);
        $event->fill([
            'type' => mb_substr($type, 0, 100), 'object_id' => $objectId, 'status' => $status,
            'message' => $message === null ? null : mb_substr($message, 0, 2000),
            'attempts' => $event->exists ? $event->attempts + 1 : 1,
        ])->save();
    }
}
