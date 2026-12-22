<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeEntry;
use App\Models\User;
use App\Services\Challenges;
use App\Services\Referrals;
use App\Services\SubscriptionService;
use App\Support\CurrentExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Challenge a friend: the student's challenges, a new one, the scoreboard and taking one. The
 * challenge link is public: a visitor, or a student without a package, gets an invitation page
 * (who sent it, the subject, the score to beat) with sign up, log in or choose a package; the
 * challenge is remembered in the session (PENDING) and offered again on the dashboard.
 */
class ChallengeController extends Controller
{
    public const PENDING = 'challenge.pending';

    public function index(Request $request, Challenges $challenges): Response
    {
        /** @var User $user */
        $user = $request->user();
        $entries = ChallengeEntry::where('user_id', $user->id)->with(['challenge.exam:id,name', 'challenge.user:id,name', 'challenge.category:id,name', 'session:id,answered_count,correct_count,total_questions'])
            ->latest('id')->limit(30)->get();
        $players = ChallengeEntry::whereIn('challenge_id', $entries->pluck('challenge_id'))
            ->groupBy('challenge_id')->selectRaw('challenge_id, COUNT(*) AS players')->pluck('players', 'challenge_id');

        return Inertia::render('challenges/Index', [
            'size' => Challenges::SIZE,
            'sizes' => Challenges::SIZES,
            'subjects' => $challenges->subjects(CurrentExam::content($request)),
            'challenges' => $entries->filter(fn (ChallengeEntry $entry): bool => $entry->challenge !== null)->map(fn (ChallengeEntry $entry): array => [
                'token' => $entry->challenge->token,
                'exam' => $entry->challenge->exam?->name,
                'subject' => $entry->challenge->category?->name,
                'by' => $entry->challenge->user_id === $user->id ? 'You' : Challenges::firstName((string) $entry->challenge->user?->name),
                'players' => (int) ($players[$entry->challenge_id] ?? 1),
                'correct' => (int) $entry->session?->correct_count,
                'answered' => (int) $entry->session?->answered_count,
                'total' => (int) ($entry->session->total_questions ?? Challenges::SIZE),
                'created_at' => $entry->challenge->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function store(Request $request, Challenges $challenges): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'size' => ['nullable', 'integer', 'in:'.implode(',', Challenges::SIZES)],
            'category_id' => ['nullable', 'integer'],
        ]);
        $challenge = $challenges->create($user, CurrentExam::content($request),
            isset($data['category_id']) ? (int) $data['category_id'] : null, (int) ($data['size'] ?? Challenges::SIZE));

        return redirect()->route('challenges.show', $challenge->token)
            ->with('status', 'Challenge ready. Answer your '.count($challenge->question_ids).' MCQs, then share the link.');
    }

    public function show(Request $request, string $token, Challenges $challenges, SubscriptionService $subscriptions, Referrals $referrals): Response|RedirectResponse
    {
        $challenge = Challenge::where('token', $token)->with(['exam:id,name,slug', 'user:id,name,referral_code', 'category:id,name'])->firstOrFail();
        $user = $request->user();
        if (! $user instanceof User || (! $user->isStaff() && ! $subscriptions->hasAnyAccess($user))) {
            return $this->invite($request, $challenge, $challenges, $referrals, $user);
        }
        if (! $user->hasVerifiedEmail()) {
            $request->session()->put(self::PENDING, $challenge->token);

            return redirect()->route('verification.notice');
        }
        $request->session()->forget(self::PENDING);
        $mine = ChallengeEntry::where('challenge_id', $challenge->id)->where('user_id', $user->id)->first(['practice_session_id']);

        return Inertia::render('challenges/Show', [
            'challenge' => [
                'token' => $challenge->token,
                'link' => route('challenges.show', $challenge->token),
                'exam' => $challenge->exam?->name,
                'subject' => $challenge->category?->name,
                'by' => $challenge->user_id === $user->id ? 'You' : Challenges::firstName((string) $challenge->user?->name),
                'mine' => $challenge->user_id === $user->id,
                'size' => count($challenge->question_ids),
                'created_at' => $challenge->created_at?->toIso8601String(),
            ],
            'target' => $challenge->user_id === $user->id ? null : $challenges->target($challenge),
            'scoreboard' => $challenges->scoreboard($challenge, $user),
            'session' => $mine?->practice_session_id,
            'canTake' => $challenges->canTake($challenge, $user),
        ]);
    }

    public function take(Request $request, string $token, Challenges $challenges): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $challenge = Challenge::where('token', $token)->firstOrFail();
        $session = $challenges->take($challenge, $user);
        $request->session()->forget(self::PENDING);

        return redirect()->route('practice.show', $session->id);
    }

    /** The invitation a visitor or a student without a package sees: no MCQ is shown. */
    private function invite(Request $request, Challenge $challenge, Challenges $challenges, Referrals $referrals, ?User $user): Response
    {
        $request->session()->put(self::PENDING, $challenge->token);
        if ($user === null) {
            // After logging in, a friend with a package comes straight back here.
            $request->session()->put('url.intended', route('challenges.show', $challenge->token, absolute: false));
        }
        $sender = $challenge->user;

        return Inertia::render('challenges/Invite', [
            'appName' => (string) config('app.name'),
            'challenge' => [
                'by' => Challenges::firstName((string) $sender?->name),
                'exam' => $challenge->exam?->name,
                'subject' => $challenge->category?->name,
                'size' => count($challenge->question_ids),
                'players' => $challenge->entries()->count(),
            ],
            'target' => $challenges->target($challenge),
            'loggedIn' => $user !== null,
            // Signing up from a friend's challenge counts as their referral.
            'registerUrl' => $sender !== null && $referrals->enabled() ? $referrals->linkFor($sender) : route('register'),
        ]);
    }
}
