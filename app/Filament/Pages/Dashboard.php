<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AnswerTrendChart;
use App\Filament\Widgets\ContentStatsWidget;
use App\Filament\Widgets\ContentWorkflow;
use App\Filament\Widgets\DashboardHero;
use App\Filament\Widgets\LatestFeedbackWidget;
use App\Filament\Widgets\LatestImportsWidget;
use App\Filament\Widgets\QuestionsByExamChart;
use App\Filament\Widgets\StudentActivityWidget;
use Filament\Pages\Dashboard as FilamentDashboard;

class Dashboard extends FilamentDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = -2;

    /** The navy banner (DashboardHero) greets and holds the actions, so the page has no header of its own. */
    public function getHeading(): string
    {
        return '';
    }

    public function getTitle(): string
    {
        return 'Dashboard';
    }

    public function getWidgets(): array
    {
        return [
            DashboardHero::class,
            ContentStatsWidget::class,
            StudentActivityWidget::class,
            AnswerTrendChart::class,
            QuestionsByExamChart::class,
            LatestImportsWidget::class,
            LatestFeedbackWidget::class,
            ContentWorkflow::class,
        ];
    }

    /** @return int|string|array<string, int|string|null> */
    public function getColumns(): int|string|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
