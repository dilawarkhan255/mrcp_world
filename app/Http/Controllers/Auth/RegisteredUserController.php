<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LandingController;
use App\Http\Middleware\RecordVisit;
use App\Models\Exam;
use App\Models\Plan;
use App\Models\User;
use App\Services\Referrals;
use App\Services\StripeCheckout;
use App\Services\SubscriptionService;
use App\Support\CardPayments;
use App\Support\ImmediateAccessConsent;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * An account is created when a student buys a subscription. With card
 * payments on (Stripe), the account is created and the student goes straight
 * to Stripe Checkout; access opens when Stripe confirms the payment. Without
 * them, the form also asks for a payment reference and an admin activates the
 * request once the payment is confirmed.
 */
class RegisteredUserController extends Controller
{
    public function create(Request $request, Referrals $referrals): Response
    {
        // Opened from a friend's link (/register?ref=CODE): the account made in this visit remembers who sent it.
        $referrals->remember($request);
        $exam = Exam::where('slug', $request->string('exam')->toString())->where('is_active', true)->first();

        return Inertia::render('auth/Register', [
            'selectedExam' => $exam?->only(['name', 'slug']),
            'plans' => $this->plans(),
            'selectedPlan' => $this->chosenPlan($request, $exam),
            'paymentInstructions' => (string) config('student.subscription.payment_instructions'),
            'google' => GoogleAuthController::enabled(),
            // The showcase beside the form: one free-demo MCQ to try (its answer is public in the demo anyway) and real totals.
            'sample' => app(LandingController::class)->sample(),
            'totals' => LandingController::totals(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request, SubscriptionService $subscriptions, StripeCheckout $checkout, Referrals $referrals): SymfonyResponse
    {
        // Paying by card needs no payment reference: Stripe confirms the payment.
        $card = CardPayments::provider() !== null;
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNotNull('qbank_id')],
            'payment_reference' => [$card ? 'nullable' : 'required', 'string', 'min:3', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            ...ImmediateAccessConsent::rules(),
        ], [
            'plan_id.required' => 'Choose the Qbank you are subscribing to.',
            'payment_reference.required' => 'Enter the reference of your payment.',
            ...ImmediateAccessConsent::messages(),
        ]);
        $plan = Plan::with('qbank')->findOrFail($request->integer('plan_id'));
        if ($plan->qbank === null || ! $plan->qbank->is_active) {
            throw ValidationException::withMessages(['plan_id' => 'This Qbank is not on sale at the moment.']);
        }

        // The account and (for a manual payment) its subscription request are saved together or not at all.
        $user = DB::transaction(function () use ($request, $plan, $subscriptions, $card, $referrals): User {
            $user = User::create([
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->toString(),
                'password' => Hash::make($request->string('password')->toString()),
            ]);
            // The country and source of the visit they signed up in (App\Http\Middleware\RecordVisit).
            $first = $request->session()->get(RecordVisit::SESSION_FIRST);
            if (is_array($first)) {
                $user->forceFill(['signup_country' => $first['country'] ?? null, 'signup_source' => $first['source'] ?? null])->save();
            }
            $user->assignRole(Role::findOrCreate('student', 'web'));
            $referrals->attach($user, $request);
            if (! $card) {
                $subscriptions->request($user, $plan->qbank, $plan, $request->string('payment_reference')->toString(), $request->filled('note') ? $request->string('note')->toString() : null);
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->forget('url.intended');

        if ($card) {
            try {
                // Straight to Stripe Checkout; the student comes back logged in.
                return Inertia::location($checkout->start($user, $plan));
            } catch (ValidationException $exception) {
                return redirect()->route('subscription.index')->with('status', 'Your account is ready. '.$exception->getMessage());
            }
        }

        return redirect()->route('subscription.index')
            ->with('status', 'Your account is ready and your request for '.$plan->qbank->name.' was sent. Access opens once the team confirms your payment.');
    }

    /**
     * Plans on sale, one or more per Qbank.
     *
     * @return list<array{id: int, qbank_id: int, qbank: string, exams: list<string>, price: string, duration: string, per_month: string|null, best_value: bool}>
     */
    private function plans(): array
    {
        $plans = Plan::where('is_active', true)->whereNotNull('qbank_id')
            ->whereHas('qbank', fn ($query) => $query->where('is_active', true))
            ->with(['qbank:id,name,sort_order', 'qbank.exams' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->select(['id', 'qbank_id', 'name'])])
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            // Grouped by Qbank (in the Qbank order), then 3 months before 5 months.
            ->sortBy([fn (Plan $a, Plan $b): int => [$a->qbank?->sort_order, $a->qbank_id] <=> [$b->qbank?->sort_order, $b->qbank_id]])
            ->values();
        // The price a month, and the cheapest a month of each Qbank marked as the best value (as on the checkout).
        $monthly = $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $plan->duration_days >= 30 ? (float) $plan->price / round($plan->duration_days / 30) : null]);
        $best = $plans->groupBy('qbank_id')->filter(fn ($group): bool => $group->count() > 1)
            ->map(fn ($group) => $group->sortBy(fn (Plan $plan) => $monthly[$plan->id] ?? INF)->first()?->id)->values()->all();

        return $plans->map(fn (Plan $plan): array => [
            'id' => $plan->id,
            'qbank_id' => (int) $plan->qbank_id,
            'qbank' => (string) $plan->qbank?->name,
            'exams' => $plan->qbank?->exams->pluck('name')->all() ?? [],
            'price' => $plan->priceLabel(),
            'duration' => $plan->durationLabel(),
            'per_month' => $monthly[$plan->id] === null ? null : $plan->moneyLabel((float) $monthly[$plan->id]).' a month',
            'best_value' => in_array($plan->id, $best, true),
        ])->all();
    }

    /** The plan from ?plan=, or the plan of the Qbank of ?exam=, when it is on sale. */
    private function chosenPlan(Request $request, ?Exam $exam): ?int
    {
        $query = Plan::where('is_active', true)->whereNotNull('qbank_id');
        $id = filter_var($request->query('plan'), FILTER_VALIDATE_INT);
        if ($id !== false) {
            return (clone $query)->whereKey($id)->value('id');
        }
        if ($exam?->qbank_id !== null) {
            return (clone $query)->where('qbank_id', $exam->qbank_id)->orderBy('sort_order')->value('id');
        }

        return null;
    }
}
