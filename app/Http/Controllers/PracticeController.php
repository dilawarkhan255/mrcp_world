<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ChallengeEntry;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionComment;
use App\Models\User;
use App\Services\CommentService;
use App\Services\PracticeService;
use App\Services\SimilarQuestions;
use App\Services\SubscriptionService;
use App\Support\CurrentExam;
use App\Support\SubjectNames;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PracticeController extends Controller
{
    private function exam(Request $request): Exam
    {
        return CurrentExam::content($request);
    }

    public function bank(Request $request, PracticeService $practice): Response
    {
        $exam = $this->exam($request);
        $demoOnly = ! CurrentExam::hasAccess($request);

        return Inertia::render('questions/Bank', [
            'exam' => CurrentExam::props($request),
            // Only subjects that have main bank MCQs (or demo MCQs without a subscription); 60 a page, so the search box sees them all.
            'categories' => Category::where('exam_id', $exam->id)
                ->whereHas('questions', $mainBank = fn ($query) => $query->published()->whereNull('past_paper_id')->when($demoOnly, fn ($query) => $query->where('is_demo', true)))
                ->withCount(['questions' => $mainBank])
                ->orderBy('sort_order')->orderBy('name')->simplePaginate(60)->withQueryString(),
            'availableQuestions' => $practice->questions($exam->id, source: PracticeService::SOURCE_MAIN, demoOnly: $demoOnly)->count(),
            // Per subject: questions answered so far and the unfinished session to continue.
            'progress' => (object) $practice->progress($request->user(), $exam, PracticeService::SOURCE_MAIN),
            'demoOnly' => $demoOnly,
            'maxQuestions' => PracticeService::MAX_QUESTIONS,
        ]);
    }

    public function papers(Request $request, PracticeService $practice): Response
    {
        $exam = $this->exam($request);

        return Inertia::render('questions/Papers', [
            'exam' => CurrentExam::props($request),
            'subjectProgress' => (object) $practice->progress($request->user(), $exam, PracticeService::SOURCE_PAST),
            'paperProgress' => (object) $practice->progress($request->user(), $exam, PracticeService::SOURCE_PAST, 'past_paper_id'),
            'subjects' => Category::where('exam_id', $exam->id)
                ->whereHas('questions', $pastPapers = fn ($query) => $query->published()->whereNotNull('past_paper_id'))
                ->withCount(['questions' => $pastPapers])
                ->orderBy('sort_order')->orderBy('name')->simplePaginate(60, ['*'], 'subjects')->withQueryString(),
            ...$this->paperLists($exam->id),
        ]);
    }

    /**
     * The exam's published papers with a published MCQ, split into real dated papers (newest
     * first) and subject-wise sets (in their list order). Placeholder years are never shown.
     *
     * @return array{papers: list<array<string, mixed>>, sets: list<array<string, mixed>>}
     */
    private function paperLists(int $examId): array
    {
        $papers = PastPaper::where('exam_id', $examId)->where('is_published', true)
            ->withCount(['questions' => fn ($query) => $query->published()])
            ->get(['id', 'title', 'year', 'sitting', 'description', 'image_path'])
            ->filter(fn (PastPaper $paper): bool => (int) $paper->getAttribute('questions_count') > 0);
        $row = fn (PastPaper $paper): array => [
            'id' => $paper->id, 'title' => $paper->displayTitle(), 'year' => $paper->realYear(), 'sitting' => $paper->sitting,
            'description' => $paper->description, 'image_url' => $paper->imageUrl(), 'questions_count' => (int) $paper->getAttribute('questions_count'),
        ];
        [$dated, $sets] = $papers->partition(fn (PastPaper $paper): bool => $paper->isDated());

        return [
            'papers' => $dated->sortBy([fn (PastPaper $a, PastPaper $b): int => $b->realYear() <=> $a->realYear(), fn (PastPaper $a, PastPaper $b): int => $b->id <=> $a->id])
                ->map($row)->values()->all(),
            'sets' => $sets->sortBy([
                fn (PastPaper $a, PastPaper $b): int => (SubjectNames::tidy((string) $a->title)['number'] ?? PHP_INT_MAX) <=> (SubjectNames::tidy((string) $b->title)['number'] ?? PHP_INT_MAX),
                fn (PastPaper $a, PastPaper $b): int => strcasecmp($a->displayTitle(), $b->displayTitle()),
            ])->map($row)->values()->all(),
        ];
    }

    public function store(Request $request, PracticeService $practice): RedirectResponse
    {
        $exam = $this->exam($request);
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:'.PracticeService::MAX_QUESTIONS],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('exam_id', $exam->id)],
            'past_paper_id' => ['nullable', 'integer', Rule::exists('past_papers', 'id')->where('exam_id', $exam->id)->where('is_published', true)],
            'source' => ['nullable', 'string', Rule::in([PracticeService::SOURCE_MAIN, PracticeService::SOURCE_PAST])],
            // A new session even when the subject or paper has an unfinished one.
            'restart' => ['nullable', 'boolean'],
        ]);
        $demoOnly = ! CurrentExam::hasAccess($request);
        if ($demoOnly && (isset($data['past_paper_id']) || ($data['source'] ?? null) === PracticeService::SOURCE_PAST)) {
            return redirect()->route('subscription.index')->with('status', 'Past paper MCQs need a subscription. The free demo questions are in the Main MCQ Bank.');
        }
        /** @var User $user */
        $user = $request->user();
        $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : null;
        $paperId = isset($data['past_paper_id']) ? (int) $data['past_paper_id'] : null;
        // A past paper is its own source; a subject or the whole bank keeps the chosen one.
        $source = $paperId !== null ? null : ($demoOnly ? PracticeService::SOURCE_MAIN : ($data['source'] ?? null));
        // Opening a subject or paper again continues the session left unfinished there, with
        // the answers already given (as Passmedicine does), unless the student starts again.
        if (! ($data['restart'] ?? false) && ($open = $practice->openSession($user, $exam, $categoryId, $paperId, $source))) {
            return redirect()->route('practice.show', $open);
        }
        $session = $practice->start($user, $exam, (int) $data['count'], $categoryId, $paperId, source: $source, demoOnly: $demoOnly);

        return redirect()->route('practice.show', $session);
    }

    public function index(Request $request): Response
    {
        // Rows come from the Yajra endpoint (StudentTableController::sessions).
        return Inertia::render('questions/Sessions', ['exam' => CurrentExam::props($request)]);
    }

    public function show(Request $request, PracticeSession $session, PracticeService $practice, CommentService $comments): Response|RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        if ($locked = $this->locked($request, $session, $practice)) {
            return $locked;
        }
        // Continuing a session of another exam (from the reminder after login) selects that exam again.
        if (CurrentExam::contentId($request) !== (int) $session->exam_id && Exam::where('is_active', true)->whereKey($session->exam_id)->exists()) {
            CurrentExam::choose($request, (int) $session->exam_id);
        }
        $data = $request->validate(['position' => ['nullable', 'integer', 'min:1', 'max:'.$session->total_questions]]);
        $position = isset($data['position']) ? (int) $data['position'] : $practice->nextPosition($session);
        $question = $practice->question($session, $position, $request->user());

        return Inertia::render('questions/Practice', [
            'session' => $session->only(['id', 'total_questions', 'answered_count', 'correct_count', 'completed_at']),
            'question' => $question,
            ...$this->discussion($question, $request, $comments),
            'navigator' => $practice->navigator($session),
            'maxQuestions' => PracticeService::MAX_QUESTIONS,
            // A session of a challenge links back to its scoreboard.
            'challenge' => ChallengeEntry::where('practice_session_id', $session->id)->with('challenge:id,token')->first()?->challenge?->token,
        ]);
    }

    public function answer(Request $request, PracticeSession $session, int $position, PracticeService $practice): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        if ($locked = $this->locked($request, $session, $practice)) {
            return $locked;
        }
        $data = $request->validate([
            'option' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);
        $practice->answer($session, $position, $data['option'], isset($data['seconds']) ? (int) $data['seconds'] : null);

        return redirect()->route('practice.show', ['session' => $session, 'position' => $position]);
    }

    /**
     * Comment threads of the question. They are only sent once the answer is
     * revealed, because a discussion can give the answer away.
     *
     * @param  array<string, mixed>  $question
     * @return array{comments: list<array<string, mixed>>|null, canModerate: bool}
     */
    public static function discussion(array $question, Request $request, CommentService $comments): array
    {
        $user = $request->user();
        // The discussion is part of the subscription, and opens once the answer is revealed.
        $visible = isset($question['result'], $question['question_id']) && CurrentExam::hasAccess($request);

        return [
            'comments' => $visible ? $comments->forQuestion((int) $question['question_id'], $user) : null,
            'canModerate' => $user !== null && $user->can('moderate', QuestionComment::class),
        ];
    }

    /**
     * A session with questions outside the free demo needs a subscription to the
     * Qbank of the session's exam, for example after a subscription expired.
     */
    private function locked(Request $request, PracticeSession $session, PracticeService $practice): ?RedirectResponse
    {
        $qbankId = Exam::qbankIdOf((int) $session->exam_id);
        if (app(SubscriptionService::class)->hasAccess($request->user(), $qbankId === null ? null : (int) $qbankId) || $practice->isDemoSession($session)) {
            return null;
        }

        return redirect()->route('subscription.index')->with('status', 'This session needs an active subscription. Renew it to continue.');
    }

    public function read(Request $request, PracticeSession $session, int $position, PracticeService $practice): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_if($position < 1 || $position > $session->total_questions, 404);
        $data = $request->validate(['read' => ['required', 'boolean']]);
        $practice->markRead($session, $position, (bool) $data['read']);

        return back();
    }

    /**
     * "Practise similar MCQs": a new practice session of the MCQs most like this answered one
     * (App\Services\SimilarQuestions). Only after the answer, so it never hints at it.
     */
    public function similar(Request $request, PracticeSession $session, int $position, PracticeService $practice, SimilarQuestions $similar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($session->user_id === $user->id, 403);
        abort_if($session->mode === PracticeSession::MODE_MOCK, 404);
        $item = $session->items()->where('position', $position)->whereNotNull('selected_option')->firstOrFail();
        $question = Question::published()->find($item->question_id);
        $ids = $question !== null ? $similar->ids($request, $user, $question) : [];
        if ($ids === []) {
            return back()->with('status', 'There are no other MCQs on this topic yet.');
        }
        // In the order found (best match first); no subject, so it never replaces the subject's own unfinished session.
        $new = $practice->startInOrder($user, CurrentExam::content($request), $ids, null, null);

        return redirect()->route('practice.show', $new);
    }

    public function flag(Request $request, PracticeSession $session, int $position, PracticeService $practice): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_if($position < 1 || $position > $session->total_questions, 404);
        $data = $request->validate(['flagged' => ['required', 'boolean']]);
        $practice->markFlagged($session, $position, (bool) $data['flagged']);

        return back();
    }
}
