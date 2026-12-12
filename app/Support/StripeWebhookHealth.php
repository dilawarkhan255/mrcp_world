<?php

namespace App\Support;

use App\Models\StripeEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Whether the Stripe webhook works, for the admin panel (Stripe webhook log and the
 * Subscriptions overview): is the secret set, when did Stripe last reach the site,
 * were deliveries rejected or did any fail. Also sends the "Send test event".
 */
final class StripeWebhookHealth
{
    public const OFF = 'off';

    public const WAITING = 'waiting';

    public const WORKING = 'working';

    public const REJECTED = 'rejected';

    public const FAILING = 'failing';

    /**
     * @return array{state: string, label: string, description: string, color: string, last_from_stripe: StripeEvent|null, last_test: StripeEvent|null, rejected_24h: int, failed_7d: int}
     */
    public static function check(): array
    {
        $fromStripe = StripeEvent::where('status', '!=', StripeEvent::STATUS_REJECTED)->where('type', 'not like', 'mrcpworld.%');
        $last = (clone $fromStripe)->latest('updated_at')->latest('id')->first();
        $lastTest = StripeEvent::where('type', StripeEvent::TEST_TYPE)->latest('updated_at')->first();
        $rejected = StripeEvent::where('status', StripeEvent::STATUS_REJECTED)->where('updated_at', '>=', now()->subDay());
        $lastRejected = (clone $rejected)->max('updated_at');
        $failed = StripeEvent::where('status', StripeEvent::STATUS_FAILED)->where('created_at', '>=', now()->subDays(7))->count();
        $rejectedCount = (clone $rejected)->count();

        [$state, $label, $description, $color] = match (true) {
            ! filled(config('services.stripe.webhook_secret')) => [self::OFF, 'Off', 'STRIPE_WEBHOOK_SECRET is not set on the server.', 'gray'],
            $failed > 0 => [self::FAILING, $failed.' failed (7 days)', 'Stripe reached the site, but handling an event went wrong: see the Error column.', 'danger'],
            $lastRejected !== null && ($last === null || $last->updated_at < $lastRejected) => [self::REJECTED, 'Rejected', 'Deliveries arrive but their signature does not match: check STRIPE_WEBHOOK_SECRET.', 'danger'],
            $last !== null => [self::WORKING, 'Working', 'Last event from Stripe '.$last->updated_at?->diffForHumans().' ('.$last->type.').', 'success'],
            default => [self::WAITING, 'No event from Stripe yet', 'Stripe sends an event after a payment, a refund or an expired checkout.', 'warning'],
        };

        return ['state' => $state, 'label' => $label, 'description' => $description, 'color' => $color,
            'last_from_stripe' => $last, 'last_test' => $lastTest, 'rejected_24h' => $rejectedCount, 'failed_7d' => $failed];
    }

    /**
     * A test event signed with the secret, the way Stripe signs: [payload, Stripe-Signature header].
     *
     * @return array{0: string, 1: string}
     */
    public static function signedTestEvent(string $secret): array
    {
        $time = time();
        $payload = (string) json_encode([
            'id' => 'evt_test_'.Str::lower(Str::random(20)), 'object' => 'event', 'type' => StripeEvent::TEST_TYPE,
            'created' => $time, 'livemode' => false,
            'data' => ['object' => ['id' => 'webhook_test', 'object' => 'webhook_test']],
        ]);

        return [$payload, 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, $secret)];
    }

    /**
     * Send a signed test event to the site's own public webhook URL, through the internet like
     * Stripe does. It shows that the URL can be reached and that the secret is read; it cannot show
     * that Stripe itself sends events (that needs an event in Stripe, such as a payment).
     *
     * @return array{ok: bool, message: string}
     */
    public static function sendTest(): array
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '') {
            return ['ok' => false, 'message' => 'STRIPE_WEBHOOK_SECRET is not set on the server.'];
        }
        [$payload, $signature] = self::signedTestEvent($secret);
        $url = route('stripe.webhook');
        try {
            $response = Http::timeout(20)
                ->withHeaders(['Stripe-Signature' => $signature, 'User-Agent' => 'Stripe/1.0 (+https://stripe.com/docs/webhooks)'])
                ->withBody($payload, 'application/json; charset=utf-8')
                ->post($url);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'The webhook URL '.$url.' could not be reached: '.$e->getMessage()];
        }

        return $response->successful()
            ? ['ok' => true, 'message' => 'The webhook URL answered '.$response->status().' and logged the test event: the site side works.']
            : ['ok' => false, 'message' => 'The webhook URL answered '.$response->status().'. '.Str::limit(trim(strip_tags($response->body())), 200)];
    }
}
