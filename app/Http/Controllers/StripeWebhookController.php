<?php

namespace App\Http\Controllers;

use App\Models\StripeEvent;
use App\Services\StripeCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

/**
 * Stripe's webhook (POST /stripe/webhook, no CSRF token, no login). Every
 * event is checked against the signing secret before anything is read.
 * Set the endpoint in the Stripe dashboard with the events
 * checkout.session.completed, checkout.session.async_payment_succeeded,
 * checkout.session.expired and charge.refunded.
 */
class StripeWebhookController extends Controller
{
    /** The events the app acts on; any other event is logged as ignored. */
    public const EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired', 'charge.refunded'];

    public function __invoke(Request $request, StripeCheckout $checkout): JsonResponse
    {
        $secret = (string) config('services.stripe.webhook_secret');
        abort_if($secret === '', 404);

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            // Shown in the admin log: a wrong STRIPE_WEBHOOK_SECRET is the usual cause.
            StripeEvent::recordRejected($request->getContent(), 'Signature check failed: '.$e->getMessage().' Check that STRIPE_WEBHOOK_SECRET matches the signing secret of this endpoint in Stripe.');

            return response()->json(['error' => 'Invalid signature.'], 400);
        }

        /** @var array<string, mixed> $object A Checkout Session, or a Charge for refunds. */
        $object = $event->data->object->toArray();
        $objectId = is_string($object['id'] ?? null) ? $object['id'] : null;
        $handled = in_array($event->type, self::EVENTS, true);
        try {
            match ($event->type) {
                'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $checkout->fulfil($object),
                'checkout.session.expired' => $objectId !== null ? $checkout->expire($objectId) : null,
                'charge.refunded' => $checkout->refund($object),
                default => null,
            };
        } catch (\Throwable $e) {
            // Logged for the admins; the error still answers 500 so Stripe sends the event again.
            StripeEvent::record($event->id, $event->type, $objectId, StripeEvent::STATUS_FAILED, $e->getMessage());
            throw $e;
        }
        StripeEvent::record($event->id, $event->type, $objectId, $handled ? StripeEvent::STATUS_PROCESSED : StripeEvent::STATUS_IGNORED);

        return response()->json(['received' => true]);
    }
}
