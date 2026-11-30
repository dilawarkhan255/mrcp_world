<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaddleCheckout;
use App\Support\CardPayments;
use App\Support\ImmediateAccessConsent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pay for a Qbank plan with Paddle (Merchant of Record). store() creates the Paddle
 * transaction; pay() shows our page with Paddle's overlay checkout; success() asks
 * Paddle whether it was paid. The webhook (PaddleWebhookController) also opens it.
 */
class PaddleCheckoutController extends Controller
{
    public function store(Request $request, PaddleCheckout $paddle): RedirectResponse
    {
        abort_unless(CardPayments::provider() === CardPayments::PADDLE, 404);
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNotNull('qbank_id')],
            ...ImmediateAccessConsent::rules(),
        ], ImmediateAccessConsent::messages());
        /** @var User $user */
        $user = $request->user();
        $subscription = $paddle->start($user, Plan::findOrFail((int) $data['plan_id']));

        return redirect()->route('subscription.paddle.pay', $subscription);
    }

    public function pay(Request $request, Subscription $subscription, PaddleCheckout $paddle): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($subscription->user_id === $user->id && $subscription->payment_provider === Subscription::PROVIDER_PADDLE, 404);
        if ($subscription->status === Subscription::STATUS_ACTIVE) {
            return redirect()->route('dashboard');
        }
        if ($subscription->status !== Subscription::STATUS_CHECKOUT || ! $subscription->paddle_transaction_id || ! $paddle->enabled()) {
            return redirect()->route('subscription.index')->with('status', 'This card payment is no longer open. You have not been charged; please choose a plan again.');
        }
        $subscription->loadMissing('qbank', 'plan');

        return Inertia::render('subscription/PaddleCheckout', [
            'checkout' => [
                'transactionId' => $subscription->paddle_transaction_id,
                'clientToken' => (string) config('services.paddle.client_token'),
                'sandbox' => $paddle->sandbox(),
                'email' => $user->email,
                'successUrl' => route('subscription.paddle.success', $subscription),
            ],
            'plan' => [
                'qbank' => (string) ($subscription->qbank->name ?? 'Qbank'),
                'duration' => (string) ($subscription->plan?->durationLabel() ?? ''),
                'price' => $subscription->plan?->priceLabel() ?? ('£'.$subscription->amount),
            ],
        ]);
    }

    public function success(Request $request, Subscription $subscription, PaddleCheckout $paddle): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($subscription->user_id === $user->id, 404);
        $subscription = $paddle->complete($subscription);

        if ($subscription->status === Subscription::STATUS_ACTIVE) {
            return redirect()->route('dashboard')
                ->with('status', 'Thank you! Your payment was received and '.($subscription->qbank->name ?? 'your Qbank').' is open until '.$subscription->ends_at?->toFormattedDateString().'.');
        }

        // Some payments are confirmed a little later; the webhook opens access then.
        return redirect()->route('subscription.index')
            ->with('status', 'Thank you. We are waiting for Paddle to confirm your payment; your access opens automatically as soon as it does.');
    }
}
