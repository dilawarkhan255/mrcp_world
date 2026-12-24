<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use App\Models\PastPaper;
use App\Models\PracticeItem;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

/**
 * One row of figures under the dashboard's welcome card: only what the card does not show
 * already (it holds MCQs live, students, answers today, active subscriptions and the waiting
 * drafts, flags, requests and feedback). The week's student figures need billing.users.view.
 */
class ContentStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected function getHeading(): ?string
    {
        return 'Library and the last 7 days';
    }

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $papers = PastPaper::query()->toBase()
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END), 0) AS published')
            ->first();

        $stats = [
            Stat::make('Questions', number_format(Question::query()->count()))
                ->description(number_format(Category::query()->count()).' subjects across all exams')
                ->descriptionIcon('heroicon-m-rectangle-stack')
                ->color('primary')
                ->icon('heroicon-o-question-mark-circle')
                ->url('/admin/questions'),
            Stat::make('Past papers', number_format((int) ($papers->total ?? 0)))
                ->description(number_format((int) ($papers->published ?? 0)).' published')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info')
                ->icon('heroicon-o-document-text')
                ->url('/admin/past-papers'),
        ];

        if (! (auth()->user()?->can('billing.users.view') ?? false)) {
            return $stats;
        }

        $data = self::week();
        $accuracy = $data['answers'] > 0 ? round($data['correct'] / $data['answers'] * 100) : 0;

        return [
            ...$stats,
            Stat::make('New students', number_format($data['new']))
                ->description('Joined in the last 7 days')
                ->descriptionIcon('heroicon-m-user-plus')
                ->icon('heroicon-o-users')
                ->color('primary')
                ->url('/admin/users'),
            Stat::make('Answers submitted', number_format($data['answers']))
                ->description($accuracy.'% answered correctly')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->icon('heroicon-o-check-badge')
                ->chart($data['daily'])
                ->color('success'),
            Stat::make('Sessions started', number_format($data['sessions']))
                ->description('Practice, mocks and reviews')
                ->descriptionIcon('heroicon-m-play')
                ->icon('heroicon-o-academic-cap')
                ->color('info'),
        ];
    }

    /**
     * The last 7 days of student activity, kept five minutes.
     *
     * @return array{new: int, answers: int, correct: int, sessions: int, daily: list<float>}
     */
    private static function week(): array
    {
        /** @var array{new: int, answers: int, correct: int, sessions: int, daily: list<float>} */
        return Cache::remember('admin.dashboard.week', now()->addMinutes(5), function (): array {
            $since = now()->subDays(7);
            $answers = PracticeItem::query()->toBase()->where('answered_at', '>=', $since)
                ->selectRaw('COUNT(*) AS answered, COALESCE(SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END), 0) AS correct')
                ->first();
            $daily = PracticeItem::query()->toBase()->where('answered_at', '>=', now()->startOfDay()->subDays(6))
                ->groupByRaw('DATE(answered_at)')
                ->selectRaw('DATE(answered_at) AS day, COUNT(*) AS answered')
                ->pluck('answered', 'day');
            $series = [];
            for ($offset = 6; $offset >= 0; $offset--) {
                $series[] = (float) ($daily[now()->subDays($offset)->toDateString()] ?? 0);
            }

            return [
                'new' => User::role('student')->where('users.created_at', '>=', $since)->count(),
                'answers' => (int) ($answers->answered ?? 0),
                'correct' => (int) ($answers->correct ?? 0),
                'sessions' => PracticeSession::query()->where('created_at', '>=', $since)->count(),
                'daily' => $series,
            ];
        });
    }
}
