<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Card payments through Paddle Billing (API v1, "Paddle Billing"). Paddle is the
 * Merchant of Record: it sells to the student and handles UK/EU VAT.
 *
 *   1. start()    creates a Paddle transaction for the plan (a non-catalog price in
 *                 GBP, VAT included) with our subscription id in custom_data;
 *   2. the student pays in Paddle's overlay checkout on our page (Paddle.js), so the
 *      card never reaches our server;
 *   3. the signed webhook (transaction.completed / transaction.paid) or the success
 *      page (which asks Paddle's API, never trusting the browser) opens access once;
 *   4. an approved full refund or chargeback (adjustment.*) closes it again.
 */
class PaddleCheckout
{
    private const PAID = ['paid', 'completed'];

    /** Seconds a webhook signature stays valid. */
    private const TOLERANCE = 300;

    public function __construct(private SubscriptionService $subscriptions) {}

    public function enabled(): bool
    {
        return filled(config('services.paddle.api_key')) && filled(config('services.paddle.client_token'));
    }

    public function sandbox(): bool
    {
        return config('services.paddle.environment') !== 'production';
    }

    /**
     * Creates (or reuses) the waiting subscription and its Paddle transaction.
     *
     * @throws ValidationException
     */
    public function start(User $user, Plan $plan): Subscription
    {
        $plan->loadMissing('qbank');
        if (! $this->enabled() || $plan->qbank === null || ! $plan->qbank->is_active || ! $plan->is_active) {
            throw ValidationException::withMessages(['plan_id' => 'This plan is not on sale at the moment.']);
        }

        // One unfinished Paddle payment per Qbank: a new attempt reuses it with the plan chosen now.
        $subscription = DB::transaction(function () use ($user, $plan): Subscription {
            Subscription::where('user_id', $user->id)->lockForUpdate()->get(['id']);
            $attributes = [
                'plan_id' => $plan->id, 'amount' => $plan->price, 'currency' => $plan->currency, 'payment_provider' => Subscription::PROVIDER_PADDLE,
                'immediate_access_accepted_at' => now(), 'paddle_transaction_id' => null,
            ];
            $open = Subscription::where('user_id', $user->id)->where('qbank_id', $plan->qbank_id)
                ->where('status', Subscription::STATUS_CHECKOUT)->where('payment_provider', Subscription::PROVIDER_PADDLE)->first();
            if ($open !== null) {
                $open->update($attributes);

                return $open;
            }

            return Subscription::create(['user_id' => $user->id, 'qbank_id' => $plan->qbank_id, 'status' => Subscription::STATUS_CHECKOUT, ...$attributes]);
        });

        $name = Str::limit(($plan->qbank->name ?? 'Qbank').' - '.$plan->durationLabel(), 150, '');
        $transaction = $this->api('post', '/transactions', [
            'items' => [[
                'quantity' => 1,
                'price' => [
                    'description' => $name,
                    'name' => $name,
                    // The plan price is what the student pays: VAT is inside it, not added on top.
                    'tax_mode' => 'internal',
                    'unit_price' => ['amount' => (string) $this->minorUnits((string) $plan->price), 'currency_code' => strtoupper((string) $plan->currency)],
                    'product' => ['name' => $name, 'tax_category' => 'standard'],
                ],
            ]],
            'currency_code' => strtoupper((string) $plan->currency),
            'custom_data' => ['subscription_id' => (string) $subscription->id, 'user_id' => (string) $user->id],
        ]);
        $id = $transaction['id'] ?? null;
        if (! is_string($id) || ! str_starts_with($id, 'txn_')) {
            report(new \RuntimeException('Paddle did not return a transaction id for subscription '.$subscription->id.'.'));
            throw ValidationException::withMessages(['plan_id' => 'The card payment could not be started. Please try again in a moment.']);
        }
        $subscription->update(['paddle_transaction_id' => $id]);

        return $subscription;
    }

    /**
     * The student is back from the checkout: ask Paddle about the transaction (the
     * browser's word proves nothing) and open access when it is paid.
     */
    public function complete(Subscription $subscription): Subscription
    {
        if ($subscription->payment_provider !== Subscription::PROVIDER_PADDLE || ! $subscription->paddle_transaction_id) {
            return $subscription;
        }
        try {
            $transaction = $this->api('get', '/transactions/'.rawurlencode((string) $subscription->paddle_transaction_id));
        } catch (ValidationException) {
            return $subscription->refresh();
        }

        return $this->fulfil($transaction) ?? $subscription->refresh();
    }

    /**
     * Opens access once for a paid transaction (from the webhook or complete()).
     * The transaction must be ours, in the plan's currency and for the plan's price.
     *
     * @param  array<string, mixed>  $transaction
     */
    public function fulfil(array $transaction): ?Subscription
    {
        $id = $transaction['id'] ?? null;
        if (! is_string($id) || ! in_array($transaction['status'] ?? null, self::PAID, true)) {
            return null;
        }

        return DB::transaction(function () use ($transaction, $id): ?Subscription {
            $subscription = Subscription::where('paddle_transaction_id', $id)->lockForUpdate()->first();
            if ($subscription === null || $subscription->status !== Subscription::STATUS_CHECKOUT) {
                return $subscription;
            }
            $custom = is_array($transaction['custom_data'] ?? null) ? $transaction['custom_data'] : [];
            $total = data_get($transaction, 'details.totals.total');
            $currency = data_get($transaction, 'currency_code', data_get($transaction, 'details.totals.currency_code'));
            $expected = $this->minorUnits((string) $subscription->amount);
            if ((string) ($custom['subscription_id'] ?? '') !== (string) $subscription->id
                || ! is_numeric($total) || (int) $total !== $expected
                || strtoupper((string) $currency) !== strtoupper((string) $subscription->currency)) {
                report(new \RuntimeException('Paddle transaction '.$id.' paid '.(is_scalar($total) ? $total : '?').' '.(is_scalar($currency) ? $currency : '?')
                    .', expected '.$expected.' '.$subscription->currency.' for subscription '.$subscription->id.'.'));
                $subscription->update(['admin_note' => 'Paddle payment did not match the plan. Check it in Paddle before activating.']);

                return $subscription;
            }

            $subscription->update(['paid_at' => now(), 'payment_reference' => $id]);
            $active = $this->subscriptions->activate($subscription, null);
            Notify::staffWith('billing.subscriptions.manage', 'Card payment received',
                ($active->user->name ?? 'A student').' paid '.($active->qbank->name ?? 'a Qbank').' by card (Paddle). Access is open.',
                '/admin/subscriptions', 'heroicon-o-credit-card', 'success');

            return $active;
        }, 3);
    }

    /**
     * An adjustment from Paddle: an approved full refund (or a chargeback) closes the
     * access it paid for. Partial refunds are left for an admin to decide.
     *
     * @param  array<string, mixed>  $adjustment
     */
    public function adjust(array $adjustment): ?Subscription
    {
        $transactionId = $adjustment['transaction_id'] ?? null;
        $action = (string) ($adjustment['action'] ?? '');
        if (! is_string($transactionId) || ($adjustment['status'] ?? null) !== 'approved' || ! in_array($action, ['refund', 'chargeback'], true)) {
            return null;
        }
        $subscription = Subscription::where('paddle_transaction_id', $transactionId)->first();
        if ($subscription === null || $subscription->status === Subscription::STATUS_CANCELLED) {
            return $subscription;
        }
        $refunded = data_get($adjustment, 'totals.total');
        $full = ($adjustment['type'] ?? null) === 'full' || $action === 'chargeback'
            || (is_numeric($refunded) && (int) $refunded >= $this->minorUnits((string) $subscription->amount));
        $what = $action === 'chargeback' ? 'Chargeback' : 'Refund';
        if (! $full) {
            $subscription->update(['admin_note' => Str::limit('Partial refund in Paddle ('.(is_scalar($refunded) ? $refunded : '?').' minor units) on '.now()->toFormattedDateString().'. Access left open.', 1000, '')]);

            return $subscription;
        }
        $this->subscriptions->cancel($subscription, Str::limit($what.' through Paddle on '.now()->toFormattedDateString().'.', 1000, ''));
        Notify::staffWith('billing.subscriptions.manage', $what.' received',
            ($subscription->user->name ?? 'A student').': '.($subscription->qbank->name ?? 'a Qbank').' was '.($action === 'chargeback' ? 'charged back' : 'refunded').' in Paddle. Access is closed.',
            '/admin/subscriptions', 'heroicon-o-receipt-refund', 'warning');

        return $subscription->refresh();
    }

    /**
     * Checks the Paddle-Signature header ("ts=…;h1=…"): HMAC-SHA256 of "ts:body"
     * with the notification destination's secret, at most five minutes old.
     */
    public function validSignature(string $payload, ?string $header): bool
    {
        $secret = (string) config('services.paddle.webhook_secret');
        if ($secret === '' || $header === null || $header === '') {
            return false;
        }
        $timestamp = null;
        $hashes = [];
        foreach (explode(';', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 'ts') {
                $timestamp = $value;
            } elseif ($key === 'h1') {
                $hashes[] = $value;
            }
        }
        if ($timestamp === null || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::TOLERANCE) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp.':'.$payload, $secret);
        foreach ($hashes as $hash) {
            if (hash_equals($expected, $hash)) {
                return true;
            }
        }

        return false;
    }

    /** £8.00 → 800 (Paddle amounts are strings in the lowest unit). */
    public function minorUnits(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * One call to Paddle's API; returns its "data".
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function api(string $method, string $path, array $body = []): array
    {
        try {
            $response = $method === 'get' ? $this->http()->get($path) : $this->http()->post($path, $body);
        } catch (ConnectionException) {
            report(new \RuntimeException('Paddle could not be reached ('.$path.').'));
            throw ValidationException::withMessages(['plan_id' => 'The payment service could not be reached. You have not been charged; please try again in a moment.']);
        }
        $data = $response->json('data');
        if (! $response->successful() || ! is_array($data)) {
            report(new \RuntimeException('Paddle '.$path.' failed with HTTP '.$response->status().': '.Str::limit((string) $response->json('error.detail', $response->json('error.code', '')), 300)));
            throw ValidationException::withMessages(['plan_id' => 'The card payment could not be started. Please try again in a moment.']);
        }

        return $data;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->sandbox() ? 'https://sandbox-api.paddle.com' : 'https://api.paddle.com')
            ->withToken((string) config('services.paddle.api_key'))
            ->acceptJson()->asJson()->timeout((int) config('services.paddle.timeout', 20));
    }
}
