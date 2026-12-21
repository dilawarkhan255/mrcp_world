<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeEntry;
use App\Models\User;
use App\Services\Challenges;
use App\Support\CurrentExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Challenge a friend: the student's challenges, a new one, the scoreboard and taking one. */
class ChallengeController extends Controller
{
    public function index(Request $request, Challenges $challenges): Response
    {
        /** @var User $user */
        $user = $request->user();
        $entries = ChallengeEntry::where('user_id', $user->id)->with(['challenge.exam:id,name', 'challenge.user:id,name', 'session:id,answered_count,correct_count,total_questions'])
            ->latest('id')->limit(30)->get();
        $players = ChallengeEntry::whereIn('challenge_id', $entries->pluck('challenge_id'))
            ->groupBy('challenge_id')->selectRaw('challenge_id, COUNT(*) AS players')->pluck('players', 'challenge_id');

        return Inertia::render('challenges/Index', [
            'size' => Challenges::SIZE,
            'challenges' => $entries->filter(fn (ChallengeEntry $entry): bool => $entry->challenge !== null)->map(fn (ChallengeEntry $entry): array => [
                'token' => $entry->challenge->token,
                'exam' => $entry->challenge->exam?->name,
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
        $challenge = $challenges->create($user, CurrentExam::content($request));

        return redirect()->route('challenges.show', $challenge->token)
            ->with('status', 'Challenge ready. Answer your '.count($challenge->question_ids).' MCQs, then share the link.');
    }

    public function show(Request $request, string $token, Challenges $challenges): Response
    {
        /** @var User $user */
        $user = $request->user();
        $challenge = Challenge::where('token', $token)->with(['exam:id,name,slug', 'user:id,name'])->firstOrFail();
        $mine = ChallengeEntry::where('challenge_id', $challenge->id)->where('user_id', $user->id)->first(['practice_session_id']);

        return Inertia::render('challenges/Show', [
            'challenge' => [
                'token' => $challenge->token,
                'link' => route('challenges.show', $challenge->token),
                'exam' => $challenge->exam?->name,
                'by' => $challenge->user_id === $user->id ? 'You' : Challenges::firstName((string) $challenge->user?->name),
                'size' => count($challenge->question_ids),
                'created_at' => $challenge->created_at?->toIso8601String(),
            ],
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

        return redirect()->route('practice.show', $session->id);
    }
}
