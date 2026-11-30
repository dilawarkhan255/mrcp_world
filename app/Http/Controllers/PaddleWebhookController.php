<?php

namespace App\Http\Controllers;

use App\Services\PaddleCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Paddle's notifications (signed with the destination's secret key, checked
 * before anything is read): a paid transaction opens access, an approved full
 * refund or a chargeback closes it. Other events are acknowledged and ignored.
 */
class PaddleWebhookController extends Controller
{
    public function __invoke(Request $request, PaddleCheckout $paddle): JsonResponse
    {
        abort_if(blank(config('services.paddle.webhook_secret')), 404);
        $payload = $request->getContent();
        if (! $paddle->validSignature($payload, $request->header('Paddle-Signature'))) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }
        $event = json_decode($payload, true);
        $data = is_array($event) && is_array($event['data'] ?? null) ? $event['data'] : null;
        if ($data === null) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        match ($event['event_type'] ?? null) {
            'transaction.completed', 'transaction.paid' => $paddle->fulfil($data),
            'adjustment.created', 'adjustment.updated' => $paddle->adjust($data),
            default => null,
        };

        return response()->json(['received' => true]);
    }
}
