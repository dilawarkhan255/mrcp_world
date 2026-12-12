<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One signed Stripe webhook event and what the app did with it (StripeWebhookController). */
class StripeEvent extends Model
{
    public const STATUS_PROCESSED = 'processed';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    /** A delivery whose signature did not match STRIPE_WEBHOOK_SECRET: nothing in it was acted on. */
    public const STATUS_REJECTED = 'rejected';

    /** The admin's "Send test event" (App\Support\StripeWebhookHealth::sendTest); not from Stripe. */
    public const TEST_TYPE = 'mrcpworld.webhook_test';

    /** At most this many rejected deliveries are logged an hour, so junk requests cannot fill the table. */
    public const MAX_REJECTED_PER_HOUR = 30;

    /** @var list<string> */
    protected $fillable = ['event_id', 'type', 'object_id', 'status', 'message', 'attempts'];

    /**
     * Log a delivery that failed the signature check, so a wrong signing secret shows up in the
     * admin log. Only a body shaped like a Stripe event is logged (its id and type are unverified).
     */
    public static function recordRejected(string $payload, string $reason): void
    {
        $data = json_decode($payload, true);
        $id = is_array($data) && is_string($data['id'] ?? null) ? $data['id'] : null;
        $type = is_array($data) && is_string($data['type'] ?? null) ? $data['type'] : null;
        if ($id === null || $type === null || ! str_starts_with($id, 'evt_')
            || self::where('status', self::STATUS_REJECTED)->where('updated_at', '>=', now()->subHour())->count() >= self::MAX_REJECTED_PER_HOUR) {
            return;
        }
        $objectId = $data['data']['object']['id'] ?? null;
        self::record('rejected:'.mb_substr($id, 0, 200), $type, is_string($objectId) ? mb_substr($objectId, 0, 200) : null, self::STATUS_REJECTED, $reason);
    }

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
