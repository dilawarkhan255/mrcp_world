<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\User;
use App\Services\PerformanceService;
use App\Services\PracticeService;
use App\Support\CurrentExam;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PerformanceService $performance, PracticeService $practice): Response
    {
        $examId = (int) CurrentExam::contentId($request);
        $user = $request->user();
        $userId = (int) $user?->id;
        $aggregate = PracticeSession::where('user_id', $userId)->where('exam_id', $examId)
            ->selectRaw('COALESCE(SUM(answered_count), 0) AS answered, COALESCE(SUM(correct_count), 0) AS correct, COUNT(*) AS sessions, COALESCE(SUM(CASE WHEN completed_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS completed')->toBase()->first();

        return Inertia::render('Dashboard', ['stats' => [
            'answered' => (int) ($aggregate->answered ?? 0),
            'correct' => (int) ($aggregate->correct ?? 0),
            'sessions' => (int) ($aggregate->sessions ?? 0),
            'completed' => (int) ($aggregate->completed ?? 0),
        ], 'trend' => $performance->dailyTrend($userId, (int) $examId),
            'coverage' => $user === null ? [] : $this->coverage($practice, $user, $examId),
            'resume' => $user === null ? null : $this->resume($user, $examId)]);
    }

    /**
     * How much of each bank the student has answered at least once (distinct MCQs).
     *
     * @return array<string, array{answered: int, total: int}>
     */
    private function coverage(PracticeService $practice, User $user, int $examId): array
    {
        $coverage = [];
        foreach ([PracticeService::SOURCE_MAIN, PracticeService::SOURCE_PAST] as $source) {
            $bank = $practice->questions($examId, source: $source);
            $coverage[$source] = [
                'total' => (clone $bank)->count(),
                'answered' => (clone $bank)->whereIn('id', $practice->answeredQuestionIds($user))->count(),
            ];
        }

        return $coverage;
    }

    /**
     * The practice session the student last worked on and has not finished, to continue in one click.
     *
     * @return array{id: int, title: string, answered: int, total: int}|null
     */
    private function resume(User $user, int $examId): ?array
    {
        $session = PracticeSession::where('user_id', $user->id)->where('exam_id', $examId)
            ->where('mode', PracticeSession::MODE_PRACTICE)->whereNull('completed_at')
            ->whereColumn('answered_count', '<', 'total_questions')
            ->with(['category:id,name', 'pastPaper:id,title'])
            ->latest('updated_at')->latest('id')->first();
        if ($session === null) {
            return null;
        }
        $title = match (true) {
            $session->pastPaper !== null => $session->pastPaper->title,
            $session->category !== null => $session->category->name.($session->source === PracticeService::SOURCE_PAST ? ' · past papers' : ''),
            default => 'Mixed practice',
        };

        return ['id' => $session->id, 'title' => $title, 'answered' => (int) $session->answered_count, 'total' => (int) $session->total_questions];
    }
}
