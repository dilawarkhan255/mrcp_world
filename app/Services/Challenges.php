<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeEntry;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Challenge a friend: a student picks SIZE random MCQs of the main bank and shares a link; every
 * subscriber of that Qbank who opens it answers the same MCQs in their own practice session, and
 * the scoreboard compares the scores. A friend without access is sent to subscribe first.
 */
class Challenges
{
    public const SIZE = 10;

    public function __construct(private readonly PracticeService $practice, private readonly SubscriptionService $subscriptions) {}

    /** A new challenge of the exam's main bank, with the creator's own go started. */
    public function create(User $user, Exam $exam): Challenge
    {
        // Only the ids are read (a few thousand integers), then chosen at random here: no ORDER BY RAND().
        $ids = Question::published()->where('exam_id', $exam->id)->whereNull('past_paper_id')->pluck('id')->all();
        if (count($ids) < 5) {
            throw ValidationException::withMessages(['challenge' => 'There are not enough MCQs in this exam for a challenge yet.']);
        }
        shuffle($ids);
        $chosen = array_slice($ids, 0, self::SIZE);
        sort($chosen);
        $challenge = Challenge::create([
            'token' => Str::lower(Str::random(20)), 'user_id' => $user->id, 'exam_id' => $exam->id, 'question_ids' => $chosen,
        ]);
        $this->take($challenge, $user);

        return $challenge;
    }

    public function canTake(Challenge $challenge, User $user): bool
    {
        return $this->subscriptions->hasAccess($user, Exam::qbankIdOf((int) $challenge->exam_id));
    }

    /** The student's go at the challenge: their session, made once. */
    public function take(Challenge $challenge, User $user): PracticeSession
    {
        if (! $this->canTake($challenge, $user)) {
            throw ValidationException::withMessages(['challenge' => 'Subscribe to this Qbank to take the challenge.']);
        }

        return DB::transaction(function () use ($challenge, $user): PracticeSession {
            $entry = ChallengeEntry::where('challenge_id', $challenge->id)->where('user_id', $user->id)->lockForUpdate()->first()
                ?? ChallengeEntry::create(['challenge_id' => $challenge->id, 'user_id' => $user->id]);
            if ($entry->session !== null) {
                return $entry->session;
            }
            $exam = Exam::findOrFail($challenge->exam_id);
            $session = $this->practice->startFromQuestions($user, $exam, $challenge->question_ids, PracticeSession::MODE_REVIEW);
            $entry->update(['practice_session_id' => $session->id]);

            return $session;
        }, 3);
    }

    /**
     * Everyone who took the challenge, best score first (first names only).
     *
     * @return list<array{name: string, me: bool, answered: int, correct: int, total: int, finished: bool}>
     */
    public function scoreboard(Challenge $challenge, User $viewer): array
    {
        return $challenge->entries()->with(['user:id,name', 'session:id,answered_count,correct_count,total_questions,completed_at'])->get()
            ->map(fn (ChallengeEntry $entry): array => [
                'name' => self::firstName((string) $entry->user?->name),
                'me' => $entry->user_id === $viewer->id,
                'answered' => (int) $entry->session?->answered_count,
                'correct' => (int) $entry->session?->correct_count,
                'total' => (int) ($entry->session->total_questions ?? count($challenge->question_ids)),
                'finished' => $entry->session !== null && ($entry->session->completed_at !== null || $entry->session->answered_count >= $entry->session->total_questions),
            ])
            ->sortBy([['correct', 'desc'], ['answered', 'asc']])->values()->all();
    }

    /** "Dr Sara Khan" → "Sara": the scoreboard shows first names only. */
    public static function firstName(string $name): string
    {
        $parts = array_values(array_filter(preg_split('/\s+/', trim($name)) ?: [], fn (string $part): bool => ! in_array(strtolower(rtrim($part, '.')), ['dr', 'prof', 'mr', 'mrs', 'ms', 'miss'], true)));

        return $parts[0] ?? 'A student';
    }
}
