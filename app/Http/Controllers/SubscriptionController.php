<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Referrals;
use App\Services\SubscriptionService;
use App\Support\CurrentExam;
use App\Support\ImmediateAccessConsent;
use App\Support\QbankContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The student's subscription page: one card per Qbank with its plan and the
 * student's state, and a request form. Payment is manual for now, so a
 * request waits until an admin activates it.
 */
class SubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionService $subscriptions, Referrals $referrals): Response
    {
        /** @var User $user */
        $user = $request->user();
        $mine = Subscription::where('user_id', $user->id)->with('qbank:id,name')->orderByDesc('id')->limit(20)->get();
        $qbanks = Qbank::where('is_active', true)->orderBy('sort_order')->orderBy('id')
            ->with([
                'exams' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->select(['id', 'qbank_id', 'name', 'content_exam_id']),
                'plans' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('duration_days'),
            ])
            ->get();
        $selected = CurrentExam::contentId($request) === null ? null : CurrentExam::selected($request)->qbank_id;

        return Inertia::render('Subscription', [
            'qbanks' => $qbanks->map(function (Qbank $qbank) use ($user, $subscriptions, $mine, $selected): array {
                $current = $subscriptions->current($user, $qbank->id);

                return [
                    'id' => $qbank->id,
                    'name' => $qbank->name,
                    'description' => $qbank->description,
                    'exams' => $qbank->exams->map(fn (Exam $exam): string => $exam->name)->all(),
                    'is_selected' => $selected === $qbank->id,
                    'has_access' => $subscriptions->hasAccess($user, $qbank->id),
                    'ends_at' => $current?->ends_at?->toIso8601String(),
                    'pending' => $mine->contains(fn (Subscription $row): bool => $row->qbank_id === $qbank->id && $row->status === Subscription::STATUS_PENDING),
                    // Real totals for the plan cards: published MCQs of the Qbank's exams.
                    'questions' => Question::published()
                        ->whereIn('exam_id', $qbank->exams->map(fn (Exam $exam): int => (int) ($exam->content_exam_id ?? $exam->id))->unique()->all())
                        ->count(),
                    'plans' => self::plans($qbank),
                    // Past papers, textbook and atlas are listed as included only when they hold published content.
                    'content' => QbankContent::for((int) $qbank->id, $qbank->exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values()->all()),
                ];
            })->all(),
            'history' => $mine->map(fn (Subscription $row): array => [
                'id' => $row->id,
                'qbank' => $row->qbank?->name,
                'state' => $row->stateLabel(),
                'status' => $row->status,
                'starts_at' => $row->starts_at?->toIso8601String(),
                'ends_at' => $row->ends_at?->toIso8601String(),
                'created_at' => $row->created_at?->toIso8601String(),
            ])->all(),
            // A student with no running package gets the focused checkout page, without the app's menu.
            'onboarding' => $onboarding = ! $user->isStaff() && ! $subscriptions->hasAnyAccess($user),
            // Refer a friend: the student's link, for subscribers only (App\Services\Referrals).
            'referral' => $onboarding ? null : $referrals->summary($user),
            'paymentInstructions' => (string) config('student.subscription.payment_instructions'),
            'selectedPlan' => $this->chosenPlan($request),
            // Back from Stripe Checkout without paying.
            'checkoutCancelled' => $request->query('checkout') === 'cancelled',
        ]);
    }

    /**
     * The plans of a Qbank with the price per month, and the cheapest per month marked
     * as the best value when there is a choice.
     *
     * @return list<array{id: int, name: string, price: string, duration_days: int, duration: string, per_month: string|null, best_value: bool}>
     */
    private static function plans(Qbank $qbank): array
    {
        $monthly = $qbank->plans->mapWithKeys(fn (Plan $plan): array => [
            $plan->id => $plan->duration_days >= 30 ? (float) $plan->price / round($plan->duration_days / 30) : null,
        ]);
        $cheapest = $qbank->plans->count() > 1 ? $monthly->filter(fn (?float $value): bool => $value !== null)->sort()->keys()->first() : null;

        return $qbank->plans->map(fn (Plan $plan): array => [
            'id' => $plan->id,
            'name' => $plan->name,
            'price' => $plan->priceLabel(),
            'duration_days' => (int) $plan->duration_days,
            'duration' => $plan->durationLabel(),
            'per_month' => $monthly[$plan->id] === null ? null : $plan->moneyLabel((float) $monthly[$plan->id]).' a month',
            'best_value' => $plan->id === $cheapest,
        ])->values()->all();
    }

    /** The ?plan= of the landing page, when it names a plan on sale. */
    private function chosenPlan(Request $request): ?int
    {
        $id = filter_var($request->query('plan'), FILTER_VALIDATE_INT);

        return $id !== false && Plan::whereKey($id)->where('is_active', true)->whereNotNull('qbank_id')->exists() ? (int) $id : null;
    }

    public function store(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNotNull('qbank_id')],
            'payment_reference' => ['required', 'string', 'min:3', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            ...ImmediateAccessConsent::rules(),
        ], ImmediateAccessConsent::messages());
        $plan = Plan::with('qbank')->findOrFail((int) $data['plan_id']);
        abort_if($plan->qbank === null || ! $plan->qbank->is_active, 404);
        /** @var User $user */
        $user = $request->user();
        $subscriptions->request($user, $plan->qbank, $plan, $data['payment_reference'], $data['note'] ?? null);

        return back()->with('status', 'Thank you. Your request for '.$plan->qbank->name.' was sent. Access opens once the team confirms your payment (and you confirm your email, if you have not yet).');
    }
}
