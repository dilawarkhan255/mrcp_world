<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\PracticeSession;
use App\Services\CommentService;
use App\Services\MockExams;
use App\Services\PracticeService;
use App\Support\CurrentExam;
use App\Support\MockCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MockExamController extends Controller
{
    /** Every mock is in strict exam mode: the student agrees to its rules before it starts. */
    private const AGREE = ['accepted'];

    private const AGREE_MESSAGE = 'Please read the exam rules and tick that you agree before you start.';

    private function exam(Request $request): Exam
    {
        return CurrentExam::content($request);
    }

    public function index(Request $request, PracticeService $practice): Response
    {
        $exam = $this->exam($request);

        return Inertia::render('questions/Mocks', [
            'exam' => CurrentExam::props($request),
            'presets' => config('student.mocks.presets'),
            'availableQuestions' => $practice->questions($exam->id)->count(),
            'fullExam' => [
                'papers' => MockExams::papers(),
                'questions' => MockExams::questionsPerPaper(),
                'minutes' => MockExams::minutesPerPaper(),
                // The student's latest full exam with a paper still open or waiting, to continue it.
                'unfinished' => PracticeSession::where('user_id', $request->user()?->id)->where('exam_id', $exam->id)
                    ->where('mode', PracticeSession::MODE_MOCK)->whereNotNull('full_exam_id')->whereNull('completed_at')
                    ->max('full_exam_id'),
            ],
            'limits' => [
                'maxQuestions' => (int) config('student.mocks.max_questions'),
                'maxMinutes' => (int) config('student.mocks.max_minutes'),
            ],
        ]);
    }

    public function store(Request $request, PracticeService $practice): RedirectResponse
    {
        $exam = $this->exam($request);
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:'.(int) config('student.mocks.max_questions')],
            'minutes' => ['required', 'integer', 'min:1', 'max:'.(int) config('student.mocks.max_minutes')],
            'agree' => self::AGREE,
        ], ['agree.accepted' => self::AGREE_MESSAGE]);
        $session = $practice->start(
            $request->user(),
            $exam,
            (int) $data['count'],
            null,
            null,
            PracticeSession::MODE_MOCK,
            (int) $data['minutes'] * 60,
        );
        $session->update(['strict' => true]);

        return redirect()->route('mocks.show', $session);
    }

    public function storeFull(Request $request, MockExams $mocks): RedirectResponse
    {
        $request->validate(['agree' => self::AGREE], ['agree.accepted' => self::AGREE_MESSAGE]);
        $first = $mocks->start($request->user(), $this->exam($request));
        PracticeSession::where('full_exam_id', $first->id)->where('user_id', $first->user_id)->update(['strict' => true]);

        return redirect()->route('mocks.show', $first);
    }

    /** The full exam's page: its papers (start the next one after a break) and, as papers close, the result. */
    public function showFull(Request $request, PracticeSession $session, MockExams $mocks): Response
    {
        $this->authorizeFull($request, $session);

        $result = $mocks->result($session);
        $result['wrong_count'] = count($result['wrong_ids']);
        unset($result['wrong_ids']);

        return Inertia::render('questions/FullExam', [
            'exam' => CurrentExam::props($request),
            'fullExam' => ['id' => $session->id, 'started_at' => $session->started_at?->toIso8601String(), ...$result, 'certificate' => MockCertificate::urlFor($session)],
        ]);
    }

    public function startPaper(Request $request, PracticeSession $session, int $paper, MockExams $mocks): RedirectResponse
    {
        $this->authorizeFull($request, $session);
        $request->validate(['agree' => self::AGREE], ['agree.accepted' => self::AGREE_MESSAGE]);
        $target = PracticeSession::where('full_exam_id', $session->id)->where('user_id', $session->user_id)->where('paper', $paper)->firstOrFail();
        $mocks->startPaper($target);

        return redirect()->route('mocks.show', $target);
    }

    /** A review session of the MCQs answered wrongly in the closed papers. */
    public function reviewWrong(Request $request, PracticeSession $session, MockExams $mocks, PracticeService $practice): RedirectResponse
    {
        $this->authorizeFull($request, $session);
        $ids = $mocks->result($session)['wrong_ids'];
        if ($ids === []) {
            return back()->with('success', 'No wrong answers to review.');
        }
        $review = $practice->startFromQuestions($request->user(), Exam::findOrFail($session->exam_id), $ids, PracticeSession::MODE_REVIEW);

        return redirect()->route('practice.show', $review);
    }

    /** Only the student's own full exam, addressed by its Paper 1. */
    private function authorizeFull(Request $request, PracticeSession $session): void
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_unless($session->mode === PracticeSession::MODE_MOCK && $session->full_exam_id === $session->id, 404);
    }

    public function show(Request $request, PracticeSession $session, PracticeService $practice, CommentService $comments): Response|RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_unless($session->mode === PracticeSession::MODE_MOCK, 404);
        if ($session->started_at === null && $session->full_exam_id !== null) {
            // A paper of a full exam not started yet: its questions stay hidden until the student starts it.
            return redirect()->route('mocks.full.show', $session->full_exam_id);
        }

        if ($session->completed_at === null && $session->isExpired()) {
            $practice->close($session);
            $session->refresh();
        }

        $position = max(1, min((int) ($request->integer('position') ?: $practice->nextPosition($session)), $session->total_questions));

        return Inertia::render('questions/Mock', [
            'session' => [
                'id' => $session->id,
                'total_questions' => $session->total_questions,
                'answered_count' => $session->answered_count,
                // Hidden while the mock runs (it would tell whether the last answer was right).
                'correct_count' => $session->hidesAnswers() ? null : $session->correct_count,
                'completed_at' => $session->completed_at?->toIso8601String(),
                'started_at' => $session->started_at?->toIso8601String(),
                'expires_at' => $session->expires_at?->toIso8601String(),
                'duration_seconds' => $session->duration_seconds,
                'strict' => (bool) $session->strict,
                'strict_warnings' => (int) $session->strict_warnings,
                'fail_after' => max(1, (int) config('student.mocks.strict.fail_after', 2)),
                'failed_at' => $session->failed_at?->toIso8601String(),
                'certificate' => $session->completed_at !== null ? MockCertificate::urlFor($session) : null,
            ],
            'fullExam' => $session->full_exam_id === null ? null : [
                'id' => (int) $session->full_exam_id, 'paper' => (int) $session->paper, 'papers' => MockExams::papers(),
            ],
            'question' => $question = $practice->question($session, $position, $request->user()),
            ...PracticeController::discussion($question, $request, $comments),
            'navigator' => $practice->navigator($session),
            'serverTime' => now()->toIso8601String(),
        ]);
    }

    public function answer(Request $request, PracticeSession $session, int $position, PracticeService $practice): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_unless($session->mode === PracticeSession::MODE_MOCK, 404);
        $data = $request->validate([
            'option' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);
        $practice->answer($session, $position, $data['option'], isset($data['seconds']) ? (int) $data['seconds'] : null);
        $session->refresh();
        $next = $session->completed_at !== null ? $position : $practice->nextPosition($session, $position);

        return redirect()->route('mocks.show', ['session' => $session, 'position' => $next]);
    }

    /** Strict exam mode: the browser reports that the student left the exam screen. */
    public function left(Request $request, PracticeSession $session, MockExams $mocks): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_unless($session->mode === PracticeSession::MODE_MOCK, 404);
        $data = $request->validate(['kind' => ['required', Rule::in(['hidden', 'blur', 'fullscreen', 'navigate'])]]);
        $mocks->strictLeft($session, $data['kind']);

        return back();
    }

    public function finish(Request $request, PracticeSession $session, PracticeService $practice): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        abort_unless($session->mode === PracticeSession::MODE_MOCK, 404);
        if ($session->started_at === null) {
            return redirect()->route('mocks.full.show', (int) $session->full_exam_id);
        }
        $practice->close($session);
        if ($session->full_exam_id !== null) {
            return redirect()->route('mocks.full.show', $session->full_exam_id);
        }

        return redirect()->route('mocks.show', $session);
    }
}
