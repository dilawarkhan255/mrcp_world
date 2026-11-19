<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Card payments through PayFast Pakistan's direct (tokenized) API, v2.3:
 *
 *   1. POST /token                 merchant id + secured key → bearer token
 *   2. POST /transaction/token     card details → temporary instrument token,
 *                                  with 3-D Secure (SIMPLE page mode) or an OTP
 *   3. POST /transaction/tokenized charge the token (with the 3DS result or OTP)
 *   4. GET  /transaction/{id}      confirm the final status, then open access
 *
 * The card number, expiry and CVV are only passed through to PayFast in step 2:
 * they are never saved, cached, logged or sent back to the browser. What is kept
 * between steps (PayFast's temporary token and transaction id) sits encrypted in
 * the cache for 20 minutes. The subscription row waits in "checkout" and is
 * activated once, under a row lock, like a Stripe payment.
 */
class PayfastCheckout
{
    /** PayFast status codes for a successful payment. */
    private const PAID = ['00', '79'];

    private const PENDING = ['001'];

    /** Codes that mean "no OTP needed, the issuer handles it". */
    private const NO_OTP = ['850'];

    private const STATE_TTL = 1200;

    public function __construct(private SubscriptionService $subscriptions) {}

    public function enabled(): bool
    {
        return filled(config('services.payfast.merchant_id')) && filled(config('services.payfast.secured_key'))
            && filled(config('services.payfast.base_url'));
    }

    /** The amount charged at PayFast for a plan ("2960.00"), or null when it cannot be converted. */
    public function amountFor(Plan $plan): ?string
    {
        $currency = (string) config('services.payfast.currency', 'PKR');
        $price = (float) $plan->price;
        if (strtoupper((string) $plan->currency) !== $currency) {
            $rate = (float) config('services.payfast.pkr_per_gbp');
            if ($currency !== 'PKR' || strtoupper((string) $plan->currency) !== 'GBP' || $rate <= 0) {
                return null;
            }
            $price *= $rate;
        }

        // Whole rupees: card schemes and PayFast both accept them, and the student sees a round price.
        return number_format(round($price), 2, '.', '');
    }

    /**
     * Starts a card payment.
     *
     * @param  array{card_number: string, expiry_month: string, expiry_year: string, cvv: string, mobile: string}  $card
     * @return array{step: string, subscription: Subscription} step: "3ds" (send the student to secure()), "otp", "paid" or "pending"
     *
     * @throws ValidationException
     */
    public function start(User $user, Plan $plan, array $card, string $ip): array
    {
        $plan->loadMissing('qbank');
        if (! $this->enabled() || $plan->qbank === null || ! $plan->qbank->is_active || ! $plan->is_active) {
            throw ValidationException::withMessages(['plan_id' => 'This plan is not on sale at the moment.']);
        }
        $amount = $this->amountFor($plan);
        if ($amount === null) {
            report(new \RuntimeException('PayFast: set PAYFAST_PKR_PER_GBP to charge plan '.$plan->id.' in '.config('services.payfast.currency').'.'));
            throw ValidationException::withMessages(['card_number' => 'Card payments are not available right now. Please try again later or use another way to pay.']);
        }

        // One unfinished PayFast payment per Qbank: a new attempt reuses the row with a new order reference.
        $subscription = DB::transaction(function () use ($user, $plan, $amount): Subscription {
            Subscription::where('user_id', $user->id)->lockForUpdate()->get(['id']);
            $attributes = [
                'plan_id' => $plan->id, 'amount' => $plan->price, 'currency' => $plan->currency, 'payment_provider' => Subscription::PROVIDER_PAYFAST,
                'charged_amount' => $amount, 'charged_currency' => config('services.payfast.currency'),
                'payfast_transaction_id' => null, 'immediate_access_accepted_at' => now(),
            ];
            $open = Subscription::where('user_id', $user->id)->where('qbank_id', $plan->qbank_id)
                ->where('status', Subscription::STATUS_CHECKOUT)->where('payment_provider', Subscription::PROVIDER_PAYFAST)->first();
            $row = $open ?? Subscription::create(['user_id' => $user->id, 'qbank_id' => $plan->qbank_id, 'status' => Subscription::STATUS_CHECKOUT, ...$attributes]);
            $row->update([...$attributes, 'payfast_basket_id' => 'MW'.$row->id.'-'.Str::upper(Str::random(10))]);

            return $row;
        });

        $state = [
            'user_id' => $user->id, 'ip' => $ip, 'mobile' => $card['mobile'], 'basket_id' => (string) $subscription->payfast_basket_id,
            'order_date' => now()->toDateString(), 'txnamt' => $amount,
            'txndesc' => Str::limit(($plan->qbank->name ?? 'Qbank').' - '.$plan->durationLabel(), 100, ''),
        ];
        $request = [
            'merchant_user_id' => (string) $user->id,
            'user_mobile_number' => $card['mobile'],
            'account_type' => 'CARD',
            'card_number' => $card['card_number'],
            'expiry_month' => $card['expiry_month'],
            'expiry_year' => $card['expiry_year'],
            'cvv' => $card['cvv'],
            'basket_id' => $state['basket_id'],
            'order_date' => $state['order_date'],
            'txnamt' => $amount,
            'data_3ds_pagemode' => 'SIMPLE',
            // The bank's 3-D Secure page posts back here; signed, as that request carries no login session.
            'data_3ds_callback_url' => URL::temporarySignedRoute('subscription.payfast.callback', now()->addSeconds(self::STATE_TTL), ['subscription' => $subscription->id]),
        ];
        $request += $this->hash([$request['merchant_user_id'], $request['user_mobile_number'], $card['card_number'], $card['expiry_month'], $card['expiry_year'], $card['cvv']]);

        $response = $this->call('post', '/transaction/token', $request, $ip);
        unset($request, $card);
        $code = $this->code($response);
        if (! is_string($response['instrument_token'] ?? null) || $response['instrument_token'] === '' || ($code !== '' && ! in_array($code, [...self::PAID, ...self::NO_OTP, '804', '803'], true))) {
            throw ValidationException::withMessages(['card_number' => $this->message($code, $response)]);
        }

        $state += [
            'instrument_token' => $response['instrument_token'],
            'transaction_id' => (string) ($response['transaction_id'] ?? ''),
            'eci' => $response['eci'] ?? null,
            'secure_id' => (string) ($response['data_3ds_secureid'] ?? ''),
            'html' => is_string($response['data_3ds_html'] ?? null) ? $response['data_3ds_html'] : null,
            'acs_url' => is_string($response['data_3ds_acsurl'] ?? null) ? $response['data_3ds_acsurl'] : null,
        ];
        $subscription->update(['payfast_transaction_id' => $state['transaction_id'] !== '' ? $state['transaction_id'] : null]);
        $this->remember($subscription, $state);

        if ($state['html'] !== null && ! ($response['isNon3DsCard'] ?? false)) {
            return ['step' => '3ds', 'subscription' => $subscription];
        }
        if (($response['otp_required'] ?? false) === true && ! in_array($code, self::NO_OTP, true)) {
            return ['step' => 'otp', 'subscription' => $subscription];
        }

        return ['step' => $this->charge($subscription, []), 'subscription' => $subscription];
    }

    /** The 3-D Secure page PayFast prepared for this payment (it sends the student to their bank), or null. */
    public function securePage(Subscription $subscription, User $user): ?string
    {
        $state = $this->state($subscription);

        return $state !== null && (int) $state['user_id'] === $user->id && $subscription->status === Subscription::STATUS_CHECKOUT ? $state['html'] : null;
    }

    /**
     * The bank sent the student back from 3-D Secure: charge with its result.
     *
     * @param  array<string, mixed>  $input  the fields the bank posted (PaRes)
     * @return string "paid", "pending" or "failed"
     */
    public function completeSecure(Subscription $subscription, array $input): string
    {
        $pares = $input['PaRes'] ?? $input['data_3ds_pares'] ?? $input['pares'] ?? null;
        $state = $this->state($subscription);
        if ($state === null || ! is_string($pares) || $pares === '') {
            $this->fail($subscription, 'The card check with your bank was not completed. You have not been charged; please try again.');

            return 'failed';
        }

        return $this->attempt($subscription, ['data_3ds_secureid' => $state['secure_id'], 'data_3ds_pares' => $pares]);
    }

    /** The student typed the OTP their bank sent. */
    public function submitOtp(Subscription $subscription, User $user, string $otp): string
    {
        $state = $this->state($subscription);
        if ($state === null || (int) $state['user_id'] !== $user->id) {
            throw ValidationException::withMessages(['otp' => 'This payment has expired. You have not been charged; please start again.']);
        }

        try {
            return $this->charge($subscription, ['otp' => $otp]);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['otp' => collect($exception->errors())->flatten()->first() ?? 'The OTP was not accepted.']);
        }
    }

    /**
     * Asks PayFast for the payment's final status and opens access when it is paid.
     * Used after a charge and by `payfast:sync` for payments still pending.
     *
     * @return string "paid", "pending" or "failed"
     */
    public function confirm(Subscription $subscription, ?string $ip = null): string
    {
        if ($subscription->payment_provider !== Subscription::PROVIDER_PAYFAST) {
            return 'failed';
        }
        if ($subscription->status === Subscription::STATUS_ACTIVE) {
            return 'paid';
        }
        $ip ??= $this->state($subscription)['ip'] ?? (string) config('services.payfast.server_ip', '127.0.0.1');
        $path = $subscription->payfast_transaction_id
            ? '/transaction/'.rawurlencode((string) $subscription->payfast_transaction_id)
            : '/transaction/basket_id/'.rawurlencode((string) $subscription->payfast_basket_id);
        $status = $this->call('get', $path, [], $ip);
        $code = $this->code($status);
        if (in_array($code, self::PAID, true)) {
            $transaction = is_string($status['transaction_id'] ?? null) && $status['transaction_id'] !== '' ? $status['transaction_id'] : $subscription->payfast_transaction_id;
            $this->fulfil($subscription, (string) $transaction, $status['basket_id'] ?? null);

            return 'paid';
        }
        if (in_array($code, self::PENDING, true)) {
            return 'pending';
        }
        $this->fail($subscription, $this->message($code, $status));

        return 'failed';
    }

    /** Refunds a PayFast payment in full and closes the access it paid for. */
    public function refund(Subscription $subscription, string $reason, string $ip): void
    {
        if ($subscription->payment_provider !== Subscription::PROVIDER_PAYFAST || $subscription->paid_at === null || ! $subscription->payfast_transaction_id) {
            throw ValidationException::withMessages(['refund' => 'Only a paid PayFast card payment can be refunded here.']);
        }
        $response = $this->call('post', '/transaction/refund/'.rawurlencode((string) $subscription->payfast_transaction_id), [
            'txnamt' => number_format((float) $subscription->charged_amount, 2, '.', ''),
            'refund_reason' => Str::limit($reason !== '' ? $reason : 'Refund requested', 200, ''),
            'customer_ip' => $ip,
        ], $ip);
        $code = $this->code($response);
        if (! in_array($code, self::PAID, true)) {
            throw ValidationException::withMessages(['refund' => 'PayFast did not accept the refund: '.$this->message($code, $response)]);
        }
        $this->subscriptions->cancel($subscription, Str::limit('Refunded through PayFast ('.$subscription->charged_amount.' '.$subscription->charged_currency.') on '
            .now()->toFormattedDateString().($reason !== '' ? ': '.$reason : '').'.', 1000, ''));
    }

    /** The message to show after a failed payment, kept for the result page. */
    public function failure(Subscription $subscription): ?string
    {
        return Cache::get($this->key($subscription).':failure');
    }

    /** @param array<string, string> $extra */
    private function attempt(Subscription $subscription, array $extra): string
    {
        try {
            return $this->charge($subscription, $extra);
        } catch (ValidationException $exception) {
            $this->fail($subscription, (string) (collect($exception->errors())->flatten()->first() ?? 'The payment did not go through.'));

            return 'failed';
        }
    }

    /**
     * Charges the temporary token, then confirms the status.
     *
     * @param  array<string, string>  $extra  otp, or the 3-D Secure result
     */
    private function charge(Subscription $subscription, array $extra): string
    {
        $state = $this->state($subscription);
        if ($state === null) {
            throw ValidationException::withMessages(['card_number' => 'This payment has expired. You have not been charged; please start again.']);
        }
        $request = [
            'instrument_token' => $state['instrument_token'],
            'merchant_user_id' => (string) $state['user_id'],
            'user_mobile_number' => $state['mobile'],
            'basket_id' => $state['basket_id'],
            'order_date' => $state['order_date'],
            'txndesc' => $state['txndesc'],
            'txnamt' => $state['txnamt'],
            'transaction_id' => $state['transaction_id'],
            ...($state['eci'] !== null ? ['eci' => is_bool($state['eci']) ? ($state['eci'] ? 'true' : 'false') : (string) $state['eci']] : []),
            ...$extra,
        ];
        $request += $this->hash([$state['instrument_token'], (string) $state['user_id'], $state['mobile'], $state['txnamt'], $extra['otp'] ?? '']);

        $response = $this->call('post', '/transaction/tokenized', $request, $state['ip']);
        $code = $this->code($response);
        if (is_string($response['transaction_id'] ?? null) && $response['transaction_id'] !== '') {
            $subscription->update(['payfast_transaction_id' => $response['transaction_id']]);
        }
        if ($code !== '' && ! in_array($code, [...self::PAID, ...self::PENDING], true)) {
            throw ValidationException::withMessages(['card_number' => $this->message($code, $response)]);
        }

        return $this->confirm($subscription->refresh(), $state['ip']);
    }

    /** Opens access once for a paid PayFast payment. */
    private function fulfil(Subscription $subscription, string $transactionId, mixed $basketId): void
    {
        DB::transaction(function () use ($subscription, $transactionId, $basketId): void {
            $locked = Subscription::whereKey($subscription->id)->lockForUpdate()->first();
            if ($locked === null || $locked->status !== Subscription::STATUS_CHECKOUT) {
                return;
            }
            // The status must be for this order, not another one.
            if (is_string($basketId) && $basketId !== '' && $basketId !== $locked->payfast_basket_id) {
                report(new \RuntimeException('PayFast status for basket '.$basketId.' does not match subscription '.$locked->id.'.'));
                $locked->update(['admin_note' => 'PayFast returned a different order reference. Check the payment in PayFast before activating.']);

                return;
            }
            $locked->update(['paid_at' => now(), 'payfast_transaction_id' => $transactionId ?: $locked->payfast_transaction_id, 'payment_reference' => $transactionId ?: $locked->payfast_basket_id]);
            $active = $this->subscriptions->activate($locked, null);
            Notify::staffWith('billing.subscriptions.manage', 'Card payment received',
                ($active->user->name ?? 'A student').' paid '.($active->qbank->name ?? 'a Qbank').' by card (PayFast, '.$active->charged_amount.' '.$active->charged_currency.'). Access is open.',
                '/admin/subscriptions', 'heroicon-o-credit-card', 'success');
        }, 3);
        Cache::forget($this->key($subscription));
    }

    private function fail(Subscription $subscription, string $message): void
    {
        Cache::put($this->key($subscription).':failure', $message, self::STATE_TTL);
        Cache::forget($this->key($subscription));
    }

    /**
     * One PayFast API call with a fresh access token. PayFast's answer is returned;
     * our request (which may hold card details) is never logged or reported.
     *
     * @param  array<string, string>  $params
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function call(string $method, string $path, array $params, string $ip): array
    {
        try {
            $token = $this->request()->post('/token', [
                'merchant_id' => (string) config('services.payfast.merchant_id'),
                'secured_key' => (string) config('services.payfast.secured_key'),
                'grant_type' => 'client_credentials',
                'customer_ip' => $ip,
            ]);
            $bearer = $token->json('token');
            if (! $token->successful() || ! is_string($bearer) || $bearer === '') {
                report(new \RuntimeException('PayFast /token failed with HTTP '.$token->status().' ('.Str::limit((string) $token->json('message'), 200).').'));
                throw ValidationException::withMessages(['card_number' => 'Card payments are not available right now. You have not been charged; please try again later.']);
            }
            $client = $this->request()->withToken($bearer);
            $response = $method === 'get' ? $client->get($path, ['customer_ip' => $ip]) : $client->post($path, $params);
        } catch (ConnectionException) {
            report(new \RuntimeException('PayFast could not be reached ('.$path.').'));
            throw ValidationException::withMessages(['card_number' => 'The payment service could not be reached. You have not been charged; please try again in a moment.']);
        }

        return $this->body($response, $path);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl((string) config('services.payfast.base_url'))
            ->asForm()->acceptJson()->timeout((int) config('services.payfast.timeout', 30));
    }

    /** @return array<string, mixed> */
    private function body(Response $response, string $path): array
    {
        $json = $response->json();
        if (! is_array($json)) {
            report(new \RuntimeException('PayFast '.$path.' returned HTTP '.$response->status().' without JSON.'));
            throw ValidationException::withMessages(['card_number' => 'The payment service did not answer correctly. You have not been charged; please try again.']);
        }

        return $json;
    }

    /**
     * secured_hash: the listed fields joined (PAYFAST_HASH_SEPARATOR, empty by default)
     * and signed with HMAC-SHA256 using PAYFAST_HASH_KEY. Left out when no key is set.
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    private function hash(array $fields): array
    {
        $key = (string) config('services.payfast.hash_key');
        if ($key === '') {
            return [];
        }

        return ['secured_hash' => hash_hmac('sha256', implode((string) config('services.payfast.hash_separator', ''), $fields), $key)];
    }

    /** @param array<string, mixed> $response */
    private function code(array $response): string
    {
        foreach (['status_code', 'code'] as $field) {
            if (is_scalar($response[$field] ?? null) && (string) $response[$field] !== '') {
                return (string) $response[$field];
            }
        }

        return '';
    }

    /** @param array<string, mixed> $response */
    private function message(string $code, array $response): string
    {
        $known = [
            '97' => 'There is not enough balance on this card.',
            '106' => 'The card\'s transaction limit was exceeded. Please contact your bank.',
            '13' => 'The amount was not accepted.',
            '14' => 'The card details are incorrect or the card is inactive.',
            '15' => 'This card number is inactive.',
            '41' => 'The details do not match the card.',
            '54' => 'This card has expired.',
            '55' => 'The OTP or PIN is not correct.',
            '75' => 'Too many wrong PIN attempts. Please try later.',
            '806' => 'The OTP could not be verified.',
            '807' => 'Too many attempts. Please wait a moment and try again.',
            '9000' => 'The payment was declined by the fraud check.',
            '002' => 'The payment timed out. You have not been charged; please try again.',
            '423' => 'The payment could not be processed right now. Please try again later.',
        ];
        $text = $known[$code] ?? (is_string($response['status_msg'] ?? null) && $response['status_msg'] !== '' ? $response['status_msg']
            : (is_string($response['message'] ?? null) && $response['message'] !== '' ? $response['message'] : 'The payment did not go through.'));

        return Str::limit($text, 200).($code !== '' ? ' (code '.$code.')' : '');
    }

    private function key(Subscription $subscription): string
    {
        return 'payfast:checkout:'.$subscription->id;
    }

    /** @param array<string, mixed> $state */
    private function remember(Subscription $subscription, array $state): void
    {
        Cache::forget($this->key($subscription).':failure');
        Cache::put($this->key($subscription), Crypt::encrypt($state), self::STATE_TTL);
    }

    /** @return array{user_id: int, ip: string, mobile: string, basket_id: string, order_date: string, txnamt: string, txndesc: string, instrument_token: string, transaction_id: string, eci: mixed, secure_id: string, html: string|null, acs_url: string|null}|null */
    private function state(Subscription $subscription): ?array
    {
        $value = Cache::get($this->key($subscription));
        if (! is_string($value)) {
            return null;
        }
        try {
            $state = Crypt::decrypt($value);
        } catch (\Throwable) {
            return null;
        }

        return is_array($state) && ($state['basket_id'] ?? null) === $subscription->payfast_basket_id ? $state : null;
    }
}
