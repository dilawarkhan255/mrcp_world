<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\PracticeSession;
use App\Models\User;
use App\Services\Challenges;
use App\Services\PerformanceService;
use App\Services\PracticeService;
use App\Services\ReadinessService;
use App\Services\Referrals;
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
        // A running mock's answers count once it closes, so the totals never tell how an answer went.
        $shown = 'CASE WHEN mode = \''.PracticeSession::MODE_MOCK.'\' AND completed_at IS NULL THEN 0 ELSE %s END';
        $aggregate = PracticeSession::where('user_id', $userId)->where('exam_id', $examId)
            ->selectRaw('COALESCE(SUM('.sprintf($shown, 'answered_count').'), 0) AS answered, COALESCE(SUM('.sprintf($shown, 'correct_count').'), 0) AS correct, COUNT(*) AS sessions, COALESCE(SUM(CASE WHEN completed_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS completed')->toBase()->first();

        return Inertia::render('Dashboard', ['stats' => [
            'answered' => (int) ($aggregate->answered ?? 0),
            'correct' => (int) ($aggregate->correct ?? 0),
            'sessions' => (int) ($aggregate->sessions ?? 0),
            'completed' => (int) ($aggregate->completed ?? 0),
        ], 'trend' => $performance->dailyTrend($userId, (int) $examId),
            'coverage' => $user === null ? [] : $this->coverage($practice, $user, $examId),
            'resume' => $user === null ? null : $this->resume($practice, $user, $examId),
            // The countdown card; a date already passed is offered again as empty.
            'examDate' => $user?->upcomingExamDate(),
            'readiness' => $user === null ? null : app(ReadinessService::class)->forStudent($userId, $examId),
            'pendingChallenge' => $user === null ? null : $this->pendingChallenge($request, $user),
            // Refer a friend (also on the Subscription page).
            'referral' => $user === null ? null : app(Referrals::class)->summary($user)]);
    }

    /**
     * A friend's challenge opened before signing up or paying (ChallengeController::PENDING), until it is taken.
     *
     * @return array{token: string, by: string, size: int, subject: string|null}|null
     */
    private function pendingChallenge(Request $request, User $user): ?array
    {
        $token = $request->session()->get(ChallengeController::PENDING);
        $challenge = is_string($token) ? Challenge::where('token', $token)->with(['user:id,name', 'category:id,name'])->first() : null;
        if ($challenge === null || $challenge->user_id === $user->id || $challenge->entries()->where('user_id', $user->id)->exists()
            || ! app(Challenges::class)->canTake($challenge, $user)) {
            return null;
        }

        return ['token' => $challenge->token, 'by' => Challenges::firstName((string) $challenge->user?->name), 'size' => count($challenge->question_ids), 'subject' => $challenge->category?->name];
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
    private function resume(PracticeService $practice, User $user, int $examId): ?array
    {
        $session = $practice->latestUnfinished($user, $examId);

        return $session === null ? null : ['id' => $session->id, 'title' => $practice->sessionTitle($session), 'answered' => (int) $session->answered_count, 'total' => (int) $session->total_questions];
    }
}
