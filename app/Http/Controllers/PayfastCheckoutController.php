<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PayfastCheckout;
use App\Support\CardPayments;
use App\Support\ImmediateAccessConsent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Pay for a Qbank plan by card through PayFast Pakistan. The card form is on
 * our page; the card details go straight to PayFast (App\Services\PayfastCheckout)
 * and are never stored. 3-D Secure sends the student to their bank, which posts
 * back to callback(); an OTP is typed on the same page.
 */
class PayfastCheckoutController extends Controller
{
    public function show(Request $request, Plan $plan, PayfastCheckout $payfast): Response
    {
        abort_unless(CardPayments::provider() === CardPayments::PAYFAST, 404);
        $plan->loadMissing('qbank');
        abort_if($plan->qbank === null || ! $plan->qbank->is_active || ! $plan->is_active, 404);
        $otp = $request->session()->get('payfast_otp');
        $amount = $payfast->amountFor($plan);

        return Inertia::render('subscription/PayfastCheckout', [
            'plan' => [
                'id' => $plan->id, 'qbank' => (string) $plan->qbank->name, 'duration' => $plan->durationLabel(), 'price' => $plan->priceLabel(),
                'charged' => $amount === null ? null : config('services.payfast.currency').' '.number_format((float) $amount, 0),
            ],
            'otpFor' => is_int($otp) ? $otp : null,
            'failure' => $request->session()->get('payfast_failure'),
        ]);
    }

    public function store(Request $request, PayfastCheckout $payfast): SymfonyResponse
    {
        abort_unless(CardPayments::provider() === CardPayments::PAYFAST, 404);
        $request->merge([
            'card_number' => preg_replace('/\D/', '', (string) $request->input('card_number')),
            'mobile' => preg_replace('/[^\d+]/', '', (string) $request->input('mobile')),
        ]);
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNotNull('qbank_id')],
            'card_number' => ['required', 'digits_between:12,19', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! self::luhn((string) $value)) {
                    $fail('This card number is not valid.');
                }
            }],
            // "09" is a month, so a pattern instead of the integer rule (which rejects leading zeros).
            'expiry_month' => ['required', 'regex:/^(0?[1-9]|1[0-2])$/'],
            'expiry_year' => ['required', 'digits:4', 'numeric', 'min:'.now()->year, 'max:'.(now()->year + 20)],
            'cvv' => ['required', 'digits_between:3,4'],
            'mobile' => ['required', 'string', 'regex:/^\+?\d{10,15}$/'],
            ...ImmediateAccessConsent::rules(),
        ], [
            'mobile.regex' => 'Enter your mobile number with digits only, for example 07123456789 or +447123456789.',
            ...ImmediateAccessConsent::messages(),
        ]);
        $expiry = now()->setDate((int) $data['expiry_year'], (int) $data['expiry_month'], 1)->endOfMonth();
        if ($expiry->isPast()) {
            throw ValidationException::withMessages(['expiry_month' => 'This card has expired.']);
        }
        /** @var User $user */
        $user = $request->user();
        $plan = Plan::findOrFail((int) $data['plan_id']);

        $result = $payfast->start($user, $plan, [
            'card_number' => (string) $data['card_number'],
            'expiry_month' => str_pad((string) (int) $data['expiry_month'], 2, '0', STR_PAD_LEFT),
            'expiry_year' => substr((string) $data['expiry_year'], -2),
            'cvv' => (string) $data['cvv'],
            'mobile' => (string) $data['mobile'],
        ], (string) $request->ip());
        unset($data);

        return match ($result['step']) {
            // The bank's 3-D Secure page is a full page on another site.
            '3ds' => Inertia::location(route('subscription.payfast.secure', $result['subscription'])),
            'otp' => redirect()->route('subscription.payfast.show', $plan)->with('payfast_otp', $result['subscription']->id),
            default => $this->result($result['subscription'], $result['step'], $payfast),
        };
    }

    /** The 3-D Secure page from PayFast; it forwards the student to their bank. */
    public function secure(Request $request, Subscription $subscription, PayfastCheckout $payfast): HttpResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $html = $payfast->securePage($subscription, $user);
        if ($html === null) {
            return redirect()->route('subscription.index')->with('status', 'This card payment has expired. You have not been charged; please try again.');
        }

        // PayFast's own page; not cached (SecurityHeaders keeps it out of other sites' frames).
        return response($html)->header('Cache-Control', 'no-store, private');
    }

    /**
     * The bank posts the 3-D Secure result here (signed URL, no session: the
     * request comes from another site). The student is then sent to result().
     */
    public function callback(Request $request, Subscription $subscription, PayfastCheckout $payfast): RedirectResponse
    {
        $payfast->completeSecure($subscription, $request->all());

        return redirect()->route('subscription.payfast.result', $subscription);
    }

    public function otp(Request $request, Subscription $subscription, PayfastCheckout $payfast): SymfonyResponse
    {
        $data = $request->validate(['otp' => ['required', 'string', 'regex:/^\d{4,8}$/']], ['otp.regex' => 'Enter the code from your bank (digits only).']);
        /** @var User $user */
        $user = $request->user();
        abort_unless($subscription->user_id === $user->id, 404);
        try {
            $step = $payfast->submitOtp($subscription, $user, (string) $data['otp']);
        } catch (ValidationException $exception) {
            $request->session()->flash('payfast_otp', $subscription->id);
            throw $exception;
        }

        return $this->result($subscription, $step, $payfast);
    }

    /** Back on our site after the bank: say what happened. */
    public function showResult(Request $request, Subscription $subscription, PayfastCheckout $payfast): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($subscription->user_id === $user->id, 404);
        $subscription->refresh();
        $step = $subscription->status === Subscription::STATUS_ACTIVE ? 'paid' : ($payfast->failure($subscription) !== null ? 'failed' : 'pending');

        return $this->result($subscription, $step, $payfast);
    }

    private function result(Subscription $subscription, string $step, PayfastCheckout $payfast): RedirectResponse
    {
        $subscription->refresh();
        if ($step === 'paid' && $subscription->status === Subscription::STATUS_ACTIVE) {
            return redirect()->route('dashboard')->with('status', 'Thank you! Your payment was received and '.($subscription->qbank->name ?? 'your Qbank')
                .' is open until '.$subscription->ends_at?->toFormattedDateString().'.');
        }
        if ($step === 'failed') {
            $plan = $subscription->plan;

            return ($plan !== null ? redirect()->route('subscription.payfast.show', $plan) : redirect()->route('subscription.index'))
                ->with('payfast_failure', $payfast->failure($subscription) ?? 'The payment did not go through. You have not been charged.');
        }

        return redirect()->route('subscription.index')
            ->with('status', 'Thank you. PayFast is still confirming your payment; your access opens automatically as soon as it does.');
    }

    /** The Luhn check digit test card numbers must pass. */
    private static function luhn(string $number): bool
    {
        $sum = 0;
        $double = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = ! $double;
        }

        return $number !== '' && $sum % 10 === 0;
    }
}
