<?php

namespace App\Services;

use App\Models\Category;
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
 * Challenge a friend: a student picks a subject (or the whole main bank) and 5, 10 or 20 MCQs, chosen
 * at random, and shares a link; every subscriber of that Qbank who opens it answers the same MCQs in
 * their own practice session, and the scoreboard compares the scores. A visitor or a student without
 * a package sees an invitation page first (ChallengeController::show).
 */
class Challenges
{
    public const SIZE = 10;

    /** @var list<int> */
    public const SIZES = [5, 10, 20];

    /** The fewest MCQs a challenge may have (a subject needs at least this many). */
    public const MIN = 5;

    public function __construct(private readonly PracticeService $practice, private readonly SubscriptionService $subscriptions) {}

    /**
     * The main-bank subjects a challenge can be made from (at least MIN published MCQs), in list order.
     *
     * @return list<array{id: int, name: string, count: int}>
     */
    public function subjects(Exam $exam): array
    {
        return Category::where('exam_id', $exam->id)
            ->withCount(['questions as main_count' => fn ($query) => $query->published()->whereNull('past_paper_id')])
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
            ->filter(fn (Category $category): bool => (int) $category->getAttribute('main_count') >= self::MIN)
            ->map(fn (Category $category): array => ['id' => (int) $category->id, 'name' => (string) $category->name, 'count' => (int) $category->getAttribute('main_count')])
            ->values()->all();
    }

    /** A new challenge of the exam's main bank (or one of its subjects), with the creator's own go started. */
    public function create(User $user, Exam $exam, ?int $categoryId = null, int $size = self::SIZE): Challenge
    {
        $size = in_array($size, self::SIZES, true) ? $size : self::SIZE;
        if ($categoryId !== null && ! Category::whereKey($categoryId)->where('exam_id', $exam->id)->exists()) {
            throw ValidationException::withMessages(['challenge' => 'Choose a subject of this exam.']);
        }
        // Only the ids are read (a few thousand integers), then chosen at random here: no ORDER BY RAND().
        $ids = Question::published()->where('exam_id', $exam->id)->whereNull('past_paper_id')
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))->pluck('id')->all();
        if (count($ids) < self::MIN) {
            throw ValidationException::withMessages(['challenge' => $categoryId === null
                ? 'There are not enough MCQs in this exam for a challenge yet.'
                : 'This subject has too few MCQs for a challenge. Choose another subject or All subjects.']);
        }
        shuffle($ids);
        $chosen = array_slice($ids, 0, $size);
        sort($chosen);
        $challenge = Challenge::create([
            'token' => Str::lower(Str::random(20)), 'user_id' => $user->id, 'exam_id' => $exam->id,
            'category_id' => $categoryId, 'question_ids' => $chosen,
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

    /**
     * The creator's result, shown to friends as the score to beat (null until they finished).
     *
     * @return array{correct: int, total: int}|null
     */
    public function target(Challenge $challenge): ?array
    {
        $session = ChallengeEntry::where('challenge_id', $challenge->id)->where('user_id', $challenge->user_id)->with('session')->first()?->session;
        if ($session === null || ($session->completed_at === null && $session->answered_count < $session->total_questions)) {
            return null;
        }

        return ['correct' => (int) $session->correct_count, 'total' => (int) $session->total_questions];
    }

    /** "Dr Sara Khan" → "Sara": the scoreboard shows first names only. */
    public static function firstName(string $name): string
    {
        $parts = array_values(array_filter(preg_split('/\s+/', trim($name)) ?: [], fn (string $part): bool => ! in_array(strtolower(rtrim($part, '.')), ['dr', 'prof', 'mr', 'mrs', 'ms', 'miss'], true)));

        return $parts[0] ?? 'A student';
    }
}
