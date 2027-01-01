<?php

namespace App\Services;

use App\Models\Bookmark;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Support\QuestionContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PracticeService
{
    /** Largest practice session; the question grid shows up to this many numbers. */
    /** A whole subject or paper fits in one session. */
    public const MAX_QUESTIONS = 1000;

    /** Longest time recorded for one answer, so a tab left open does not skew averages. */
    public const MAX_ANSWER_SECONDS = 3600;

    public const MIN_DURATION_SECONDS = 60;

    public const MAX_DURATION_SECONDS = 10800;

    /** Main MCQ bank: published MCQs that belong to no past paper (owner's choice again, 2026-12-06). */
    public const SOURCE_MAIN = 'main';

    /** Past paper MCQs: questions that belong to a past paper. */
    public const SOURCE_PAST = 'past';

    /** @return Builder<Question> */
    public function questions(int $examId, ?int $categoryId = null, ?int $paperId = null, ?string $source = null, bool $demoOnly = false): Builder
    {
        return Question::published()->where('exam_id', $examId)
            ->when($demoOnly, fn (Builder $query) => $query->where('is_demo', true))
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($paperId, fn (Builder $query) => $query->where('past_paper_id', $paperId))
            ->when($source === self::SOURCE_MAIN, fn (Builder $query) => $query->whereNull('past_paper_id'))
            ->when($source === self::SOURCE_PAST, fn (Builder $query) => $query->whereNotNull('past_paper_id'));
    }

    /**
     * @param  list<int>|null  $questionIds  Restrict the session to these question ids, in the given order.
     */
    public function start(
        User $user,
        Exam $exam,
        int $limit,
        ?int $categoryId,
        ?int $paperId,
        string $mode = PracticeSession::MODE_PRACTICE,
        ?int $durationSeconds = null,
        ?array $questionIds = null,
        ?string $source = null,
        bool $demoOnly = false,
    ): PracticeSession {
        if ($limit < 1 || $limit > self::MAX_QUESTIONS) {
            throw ValidationException::withMessages(['count' => 'Choose 1–'.self::MAX_QUESTIONS.' questions.']);
        }
        if ($durationSeconds !== null && ($durationSeconds < self::MIN_DURATION_SECONDS || $durationSeconds > self::MAX_DURATION_SECONDS)) {
            throw ValidationException::withMessages(['minutes' => 'Choose a duration between 1 and 180 minutes.']);
        }

        return DB::transaction(function () use ($user, $exam, $limit, $categoryId, $paperId, $mode, $durationSeconds, $questionIds, $source, $demoOnly) {
            $base = $this->questions($exam->id, $categoryId, $paperId, $source, $demoOnly);
            if ($questionIds !== null) {
                $base = $base->whereIn('id', $questionIds);
            }
            if (! (clone $base)->exists()) {
                throw ValidationException::withMessages(['count' => 'No published questions match these filters yet.']);
            }
            if ($questionIds !== null) {
                $questions = $this->pick($base, $limit);
            } elseif ($mode === PracticeSession::MODE_MOCK) {
                // Mocks: spread over the subjects, in shuffled order (normal practice keeps pick()).
                $questions = $this->questionsInOrder($this->spreadIds($base, $user, $limit));
            } else {
                // MCQs the student has not answered before come first; answered ones only fill the rest.
                $answered = $this->answeredQuestionIds($user);
                $questions = $this->pick((clone $base)->whereNotIn('id', $answered), $limit);
                if ($questions->count() < $limit) {
                    $questions = $questions->concat($this->pick((clone $base)->whereIn('id', $answered), $limit - $questions->count()));
                }
            }

            return $this->store($user, $exam, $questions, [
                'category_id' => $categoryId, 'past_paper_id' => $paperId,
                'source' => $questionIds === null ? $source : null,
                'mode' => $mode, 'duration_seconds' => $durationSeconds,
            ]);
        }, 3);
    }

    /**
     * A practice session of a subject in the order the student sees its list, starting at the
     * MCQ they clicked: Next then goes on through the subject instead of ending after one MCQ. Also the
     * "Similar MCQs" session (no subject or source, so it never counts as the subject's unfinished session).
     *
     * @param  list<int>  $questionIds  In the order of the session.
     */
    public function startInOrder(User $user, Exam $exam, array $questionIds, ?int $categoryId, ?string $source): PracticeSession
    {
        $questionIds = array_slice(array_values(array_unique(array_map('intval', $questionIds))), 0, self::MAX_QUESTIONS);
        $questions = Question::published()->where('exam_id', $exam->id)->whereIn('id', $questionIds)->with('category:id,name')->get()->keyBy('id');
        $ordered = new EloquentCollection(array_values(array_filter(array_map(fn (int $id) => $questions->get($id), $questionIds))));
        if ($ordered->isEmpty()) {
            throw ValidationException::withMessages(['question_id' => 'This question is not available.']);
        }

        return DB::transaction(fn () => $this->store($user, $exam, $ordered, [
            'category_id' => $categoryId, 'past_paper_id' => null, 'source' => $source,
            'mode' => PracticeSession::MODE_PRACTICE, 'duration_seconds' => null,
        ]), 3);
    }

    /**
     * Create the session row and its items (with snapshots), in the order given.
     *
     * @param  EloquentCollection<int, Question>  $questions
     * @param  array{category_id: int|null, past_paper_id: int|null, source: string|null, mode: string, duration_seconds: int|null, full_exam_id?: int|null, paper?: int|null}  $attributes
     */
    public function store(User $user, Exam $exam, EloquentCollection $questions, array $attributes): PracticeSession
    {
        $startedAt = now();
        $durationSeconds = $attributes['duration_seconds'];
        $session = PracticeSession::create([
            ...$attributes,
            'user_id' => $user->id, 'exam_id' => $exam->id, 'total_questions' => $questions->count(),
            'started_at' => $startedAt,
            'expires_at' => $durationSeconds === null ? null : $startedAt->copy()->addSeconds($durationSeconds),
        ]);
        $items = [];
        foreach ($questions->values() as $index => $question) {
            $items[] = [
                'practice_session_id' => $session->id, 'question_id' => $question->id, 'position' => $index + 1,
                'snapshot' => json_encode($this->snapshot($question), JSON_THROW_ON_ERROR),
            ];
        }
        // In chunks: each row carries a snapshot, and one huge INSERT can pass the server's packet limit.
        foreach (array_chunk($items, 50) as $chunk) {
            DB::table('practice_items')->insert($chunk);
        }

        return $session;
    }

    /**
     * Up to $limit questions of the query from a random point onwards, wrapping
     * round to the start. An indexed seek avoids ORDER BY RAND() on the whole bank.
     *
     * @param  Builder<Question>  $query
     * @return EloquentCollection<int, Question>
     */
    private function pick(Builder $query, int $limit): EloquentCollection
    {
        $min = (clone $query)->min('id');
        $max = (clone $query)->max('id');
        if ($limit < 1 || $min === null || $max === null) {
            return new EloquentCollection;
        }
        $pivot = random_int((int) $min, (int) $max);
        $questions = (clone $query)->with('category:id,name')->where('id', '>=', $pivot)->orderBy('id')->limit($limit)->get();
        if ($questions->count() < $limit) {
            $questions = $questions->concat((clone $query)->with('category:id,name')->where('id', '<', $pivot)->orderBy('id')->limit($limit - $questions->count())->get());
        }

        return $questions;
    }

    /**
     * Mock questions spread over the subjects. Each subject gives its share: $quotas (category id =>
     * questions, scaled to $limit; a full exam's blueprint) or, without quotas, its share of the MCQs
     * in the query. Within a subject the MCQs the student has not answered come first, at random. A
     * subject short of MCQs (or missing from the quotas) is filled from the others, unanswered first.
     * The ids come back in shuffled order. They are shuffled in PHP, never with ORDER BY RAND().
     *
     * @param  Builder<Question>  $query
     * @param  array<int, int>  $quotas
     * @return list<int>
     */
    public function spreadIds(Builder $query, User $user, int $limit, array $quotas = []): array
    {
        $rows = (clone $query)->toBase()->get(['id', 'category_id']);
        $limit = min($limit, $rows->count());
        if ($limit < 1) {
            return [];
        }
        $answered = array_flip($this->answeredQuestionIds($user)->pluck('question_id')->map(fn ($id): int => (int) $id)->all());
        $groups = [];
        foreach ($rows as $row) {
            $groups[(int) ($row->category_id ?? 0)][] = (int) $row->id;
        }
        foreach ($groups as $key => $ids) {
            $new = array_values(array_filter($ids, fn (int $id): bool => ! isset($answered[$id])));
            $old = array_values(array_filter($ids, fn (int $id): bool => isset($answered[$id])));
            shuffle($new);
            shuffle($old);
            $groups[$key] = [...$new, ...$old];
        }
        $take = self::apportion($quotas !== [] ? $quotas : array_map('count', $groups), $limit);

        $chosen = [];
        $new = [];
        $old = [];
        foreach ($groups as $key => $ids) {
            $count = min($take[$key] ?? 0, count($ids));
            array_push($chosen, ...array_slice($ids, 0, $count));
            foreach (array_slice($ids, $count) as $id) {
                if (isset($answered[$id])) {
                    $old[] = $id;
                } else {
                    $new[] = $id;
                }
            }
        }
        if (count($chosen) < $limit) {
            shuffle($new);
            shuffle($old);
            array_push($chosen, ...array_slice([...$new, ...$old], 0, $limit - count($chosen)));
        }
        shuffle($chosen);

        return $chosen;
    }

    /**
     * Split $total between the keys in proportion to their weights (largest remainder; ties at random).
     *
     * @param  array<int, int>  $weights
     * @return array<int, int>
     */
    public static function apportion(array $weights, int $total): array
    {
        $sum = array_sum($weights);
        if ($sum <= 0 || $total <= 0) {
            return array_map(fn (): int => 0, $weights);
        }
        $result = [];
        $remainders = [];
        foreach ($weights as $key => $weight) {
            $exact = $weight * $total / $sum;
            $result[$key] = (int) floor($exact);
            $remainders[] = ['key' => $key, 'rest' => $exact - $result[$key]];
        }
        shuffle($remainders);
        usort($remainders, fn (array $a, array $b): int => $b['rest'] <=> $a['rest']);
        $left = $total - array_sum($result);
        foreach ($remainders as $remainder) {
            if ($left-- <= 0) {
                break;
            }
            $result[$remainder['key']]++;
        }

        return $result;
    }

    /**
     * Published questions by id, in the order of the ids (with their subject, for the snapshot).
     *
     * @param  list<int>  $ids
     * @return EloquentCollection<int, Question>
     */
    public function questionsInOrder(array $ids): EloquentCollection
    {
        $questions = Question::published()->whereIn('id', $ids)->with('category:id,name')->get()->keyBy('id');

        return new EloquentCollection(array_values(array_filter(array_map(fn (int $id) => $questions->get($id), $ids))));
    }

    /** The ids of every question this student has answered, in any session. */
    public function answeredQuestionIds(User $user): QueryBuilder
    {
        return DB::table('practice_items')
            ->join('practice_sessions', 'practice_sessions.id', '=', 'practice_items.practice_session_id')
            ->where('practice_sessions.user_id', $user->id)
            ->whereNotNull('practice_items.selected_option')
            ->whereNotNull('practice_items.question_id')
            ->select('practice_items.question_id');
    }

    /**
     * The student's unfinished practice session of this subject or paper (and
     * source), to continue where they left off; null when there is none.
     */
    public function openSession(User $user, Exam $exam, ?int $categoryId, ?int $paperId, ?string $source): ?PracticeSession
    {
        if ($categoryId === null && $paperId === null) {
            return null;
        }

        return PracticeSession::where('user_id', $user->id)->where('exam_id', $exam->id)
            ->where('mode', PracticeSession::MODE_PRACTICE)->whereNull('completed_at')
            ->where('category_id', $categoryId)->where('past_paper_id', $paperId)->where('source', $source)
            ->whereColumn('answered_count', '<', 'total_questions')
            ->latest('id')->first();
    }

    /**
     * The practice session the student last worked on and has not finished, in one
     * exam or (with no exam) in any exam: the "continue where you left off" session.
     */
    public function latestUnfinished(User $user, ?int $examId = null): ?PracticeSession
    {
        return PracticeSession::where('user_id', $user->id)
            ->when($examId !== null, fn ($query) => $query->where('exam_id', $examId))
            ->where('mode', PracticeSession::MODE_PRACTICE)->whereNull('completed_at')
            ->whereColumn('answered_count', '<', 'total_questions')
            ->with(['category:id,name', 'pastPaper:id,title'])
            ->latest('updated_at')->latest('id')->first();
    }

    /** What a session is called for the student: its paper, its subject or "Mixed practice". */
    public function sessionTitle(PracticeSession $session): string
    {
        return match (true) {
            $session->pastPaper !== null => $session->pastPaper->title,
            $session->category !== null => $session->category->name.($session->source === self::SOURCE_PAST ? ' · past papers' : ''),
            default => 'Mixed practice',
        };
    }

    /**
     * How many questions of each subject (or past paper) the student has answered,
     * and their unfinished session there, keyed by subject or paper id.
     *
     * @return array<int, array{answered: int, open_session: int|null}>
     */
    public function progress(User $user, Exam $exam, string $source, string $by = 'category_id'): array
    {
        $answered = DB::table('questions')
            ->where('exam_id', $exam->id)->where('is_published', true)->whereNull('deleted_at')
            ->when($source === self::SOURCE_MAIN, fn ($query) => $query->whereNull('past_paper_id'))
            ->when($source === self::SOURCE_PAST, fn ($query) => $query->whereNotNull('past_paper_id'))
            ->whereIn('id', $this->answeredQuestionIds($user))
            ->groupBy($by)->selectRaw($by.' AS owner, COUNT(*) AS answered')
            ->pluck('answered', 'owner');
        $sessionSource = $by === 'past_paper_id' ? null : $source;
        $open = PracticeSession::where('user_id', $user->id)->where('exam_id', $exam->id)
            ->where('mode', PracticeSession::MODE_PRACTICE)->whereNull('completed_at')
            ->whereColumn('answered_count', '<', 'total_questions')->whereNotNull($by)
            ->when($by === 'category_id', fn ($query) => $query->whereNull('past_paper_id')->where('source', $sessionSource))
            ->when($by === 'past_paper_id', fn ($query) => $query->whereNull('category_id'))
            ->orderBy('id')->pluck('id', $by);

        $progress = [];
        foreach ($answered->keys()->merge($open->keys())->unique() as $owner) {
            // Questions with no subject (or paper) group under an empty key: nothing to show for them.
            if ($owner !== '') {
                $progress[(int) $owner] = ['answered' => (int) ($answered[$owner] ?? 0), 'open_session' => isset($open[$owner]) ? (int) $open[$owner] : null];
            }
        }

        return $progress;
    }

    /**
     * Start a session from a chosen set of questions, for example a review
     * queue or the bookmarks of a student.
     *
     * @param  list<int>  $questionIds
     */
    public function startFromQuestions(User $user, Exam $exam, array $questionIds, string $mode = PracticeSession::MODE_REVIEW): PracticeSession
    {
        $questionIds = array_values(array_unique(array_map('intval', $questionIds)));
        if ($questionIds === []) {
            throw ValidationException::withMessages(['question_ids' => 'Choose at least one question.']);
        }
        if (count($questionIds) > self::MAX_QUESTIONS) {
            throw ValidationException::withMessages(['question_ids' => 'Choose at most '.self::MAX_QUESTIONS.' questions.']);
        }
        $available = Question::published()->where('exam_id', $exam->id)->whereIn('id', $questionIds)->pluck('id')->all();
        if ($available === []) {
            throw ValidationException::withMessages(['question_ids' => 'None of these questions are available.']);
        }

        return $this->start($user, $exam, count($available), null, null, $mode, null, $available);
    }

    /**
     * Everything a session needs to show and score a question later, so admin
     * edits never change an old result.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Question $question): array
    {
        return [
            'body' => $question->body, 'options' => $question->options, 'correct_option' => $question->correct_option,
            'explanation' => $question->explanation, 'code' => $question->code,
            'key_points' => $question->key_points, 'mnemonics' => $question->mnemonics, 'references' => $question->references,
            'youtube_url' => $question->youtube_url, 'youtube_links' => $question->youtube_links, 'image_links' => $question->image_links,
            'image_search' => $question->image_search, 'image_search_sites' => $question->image_search_sites,
            'labels' => [
                'subject' => $question->category?->name, 'system' => $question->system,
                'repeats' => (int) $question->repeat_count, 'reference' => $question->source_reference,
            ],
        ];
    }

    public function answer(PracticeSession $session, int $position, string $option, ?int $seconds = null): void
    {
        DB::transaction(function () use ($session, $position, $option, $seconds) {
            $locked = PracticeSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($locked->mode === PracticeSession::MODE_MOCK && $locked->started_at === null) {
                // Paper 2 of a full exam waits until the student starts it (its timer starts then).
                throw ValidationException::withMessages(['option' => 'Start this paper first.']);
            }
            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                throw ValidationException::withMessages(['option' => 'Time is up for this mock. Unanswered questions stay unanswered.']);
            }
            if ($locked->mode === PracticeSession::MODE_MOCK && $locked->completed_at !== null) {
                // A closed mock shows the answers: it never takes another one (2027-01-01).
                throw ValidationException::withMessages(['option' => 'This mock is closed. Unanswered questions stay unanswered.']);
            }
            $item = $locked->items()->where('position', $position)->firstOrFail();
            if ($item->answered_at !== null) {
                if ($item->selected_option !== $option) {
                    throw ValidationException::withMessages(['option' => 'This answer is already saved and cannot be changed.']);
                }

                return; // A retried HTTP submission must never count twice.
            }
            $snapshot = $item->snapshot;
            if (! isset($snapshot['options'][$option])) {
                throw ValidationException::withMessages(['option' => 'Choose an available answer.']);
            }
            $correct = $snapshot['correct_option'] === $option;
            $item->update([
                'selected_option' => $option, 'is_correct' => $correct, 'answered_at' => now(),
                'time_seconds' => $seconds === null ? null : max(0, min($seconds, self::MAX_ANSWER_SECONDS)),
            ]);
            $answered = $locked->answered_count + 1;
            $locked->update([
                'answered_count' => $answered, 'correct_count' => $locked->correct_count + (int) $correct,
                'completed_at' => $answered === $locked->total_questions ? now() : null,
            ]);
        }, 3);
    }

    /**
     * Close a session that is no longer running. Answers already saved are kept;
     * unanswered questions stay unanswered and are never scored.
     */
    public function close(PracticeSession $session): void
    {
        DB::transaction(function () use ($session) {
            $locked = PracticeSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($locked->completed_at === null) {
                $locked->update(['completed_at' => now()]);
            }
        }, 3);
    }

    /**
     * The question shown to the student. A mock only reveals the correct answer
     * once the mock is closed, so the student is not given feedback mid-exam.
     *
     * @return array<string, mixed>
     */
    public function question(PracticeSession $session, int $position, ?User $user = null): array
    {
        $item = $session->items()->where('position', $position)->firstOrFail();
        $snapshot = $item->snapshot;
        $labels = is_array($snapshot['labels'] ?? null) ? $snapshot['labels'] : [];
        $payload = [
            'position' => $item->position,
            'code' => $snapshot['code'],
            'body' => $snapshot['body'],
            'body_html' => QuestionContent::stemHtml($snapshot['body']),
            'options' => $snapshot['options'],
            'selected_option' => $item->selected_option,
            'is_read' => $item->read_at !== null,
            'is_flagged' => $item->flagged_at !== null,
            'labels' => [
                'subject' => $labels['subject'] ?? null,
                'system' => $labels['system'] ?? null,
                'repeats' => (int) ($labels['repeats'] ?? 0),
                // The source label often names the answer (an upload's topic): only inside result, as "topic".
                'reference' => null,
            ],
        ];
        if ($item->question_id !== null) {
            $bookmark = $user === null ? null : Bookmark::where('user_id', $user->id)->where('question_id', $item->question_id)->first();
            $payload['question_id'] = $item->question_id;
            $payload['is_bookmarked'] = $bookmark !== null;
            $payload['bookmark_id'] = $bookmark?->id;
            $payload['note'] = $bookmark?->note;
        }
        $reveal = $session->mode === PracticeSession::MODE_MOCK ? $session->completed_at !== null : true;
        if ($reveal && $item->answered_at !== null) {
            $payload['result'] = [
                'is_correct' => $item->is_correct,
                'correct_option' => $snapshot['correct_option'],
                ...QuestionContent::reveal($snapshot),
                'time_seconds' => $item->time_seconds,
                'candidates' => $item->question_id === null ? null : app(CandidateStatsService::class)->forQuestion($item->question_id),
                // Right sidebar: textbook, atlas and search links of this MCQ (after the answer only).
                'resources' => app(QuestionResources::class)->forQuestion($item->question_id, $snapshot),
                // "Updated for current guidance" (set by editors), read from the MCQ as it is today.
                'guideline_update' => $item->question_id === null ? null : self::guidelineUpdate($item->question_id),
            ];
        }

        return $payload;
    }

    /** True when every question of the session is a free demo question. */
    public function isDemoSession(PracticeSession $session): bool
    {
        return ! DB::table('practice_items as pi')
            ->leftJoin('questions as q', 'q.id', '=', 'pi.question_id')
            ->where('pi.practice_session_id', $session->id)
            ->where(fn ($query) => $query->whereNull('q.id')->orWhere('q.is_demo', false))
            ->exists();
    }

    /** The first unanswered position, or the last position when everything is answered. */
    public function nextPosition(PracticeSession $session, ?int $after = null): int
    {
        $unanswered = $session->items()->whereNull('answered_at')->orderBy('position');
        if ($after !== null) {
            $next = (clone $unanswered)->where('position', '>', $after)->value('position');
            if ($next !== null) {
                return (int) $next;
            }
        }
        $first = (clone $unanswered)->value('position');

        return $first !== null ? (int) $first : $session->total_questions;
    }

    /**
     * Per-question progress for the question grid. Correctness is only given
     * when the session reveals answers, so an open mock never leaks it.
     *
     * @return list<array{position: int, answered: bool, read: bool, flagged: bool, correct: bool|null}>
     */
    public function navigator(PracticeSession $session): array
    {
        $reveal = $session->mode !== PracticeSession::MODE_MOCK || $session->completed_at !== null;

        return $session->items()->orderBy('position')->toBase()->get(['position', 'answered_at', 'read_at', 'flagged_at', 'is_correct'])
            ->map(fn ($item): array => [
                'position' => (int) $item->position,
                'answered' => $item->answered_at !== null,
                'read' => $item->read_at !== null,
                'flagged' => $item->flagged_at !== null,
                'correct' => $reveal && $item->answered_at !== null ? (bool) $item->is_correct : null,
            ])
            ->all();
    }

    /** Mark a question of a session as read, or clear the mark. */
    public function markRead(PracticeSession $session, int $position, bool $read): void
    {
        $session->items()->where('position', $position)->firstOrFail()->update(['read_at' => $read ? now() : null]);
    }

    /** Flag a question of a session to come back to it, or clear the flag. */
    public function markFlagged(PracticeSession $session, int $position, bool $flagged): void
    {
        $session->items()->where('position', $position)->firstOrFail()->update(['flagged_at' => $flagged ? now() : null]);
    }

    /**
     * When an editor last brought the MCQ in line with current guidance, and what changed.
     *
     * @return array{date: string, note: string|null}|null
     */
    public static function guidelineUpdate(int $questionId): ?array
    {
        $question = Question::withTrashed()->whereKey($questionId)->first(['id', 'guideline_updated_at', 'guideline_note']);
        if ($question?->guideline_updated_at === null) {
            return null;
        }

        return ['date' => $question->guideline_updated_at->format('F Y'), 'note' => $question->guideline_note];
    }
}
