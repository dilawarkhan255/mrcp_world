<?php

namespace App\Filament\Widgets;

use App\Models\ContactMessage;
use App\Models\Feedback;
use App\Models\PracticeItem;
use App\Models\Question;
use App\Models\QuestionImport;
use App\Models\Subscription;
use App\Models\User;
use App\Support\SeasonalThemes;
use Filament\Widgets\Widget;

/**
 * The navy welcome banner at the top of the admin dashboard: greeting, today's date,
 * the day's real figures the user may see, what is waiting for a person, and the
 * usual first actions. Nothing here is invented: every figure is a count.
 */
class DashboardHero extends Widget
{
    protected static string $view = 'filament.widgets.dashboard-hero';

    protected static ?int $sort = -10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function greeting(): string
    {
        $hour = (int) now('Europe/London')->format('G');
        $name = trim((string) strtok((string) (auth()->user()->name ?? ''), ' '));
        $hello = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        return $hello.($name !== '' ? ', '.$name : '');
    }

    /** @return list<array{label: string, value: string, hint: string, href: string|null}> */
    public function figures(): array
    {
        $user = auth()->user();
        $figures = [];
        if ($user?->can('viewAny', Question::class)) {
            $figures[] = ['label' => 'MCQs live', 'value' => number_format(Question::where('is_published', true)->count()), 'hint' => 'Published for students', 'href' => '/admin/questions'];
        }
        if ($user?->can('billing.users.view')) {
            $figures[] = ['label' => 'Students', 'value' => number_format(User::role('student')->count()), 'hint' => 'Registered accounts', 'href' => '/admin/users'];
            $figures[] = ['label' => 'Answers today', 'value' => number_format(PracticeItem::where('answered_at', '>=', now()->startOfDay())->count()), 'hint' => 'MCQs answered since midnight', 'href' => null];
        }
        if ($user?->can('viewAny', Subscription::class)) {
            $figures[] = ['label' => 'Active subscriptions', 'value' => number_format(Subscription::query()->current()->count()), 'hint' => 'Running right now', 'href' => '/admin/subscriptions'];
        }

        return $figures;
    }

    /**
     * What waits for a person, only the lines with something in them.
     *
     * @return list<array{label: string, count: int, href: string}>
     */
    public function waiting(): array
    {
        $user = auth()->user();
        $items = [];
        if ($user?->can('viewAny', Question::class)) {
            $items[] = ['label' => 'flagged for review', 'count' => Question::where('needs_review', true)->count(), 'href' => '/admin/questions?tableFilters[needs_review][value]=1'];
            $items[] = ['label' => 'drafts', 'count' => Question::where('is_published', false)->count(), 'href' => '/admin/questions?tableFilters[is_published][value]=0'];
        }
        if ($user?->can('viewAny', Subscription::class)) {
            $items[] = ['label' => 'subscription requests', 'count' => Subscription::where('status', Subscription::STATUS_PENDING)->count(), 'href' => '/admin/subscriptions?tableFilters[status][value]=pending'];
        }
        if ($user?->can('viewAny', Feedback::class)) {
            $items[] = ['label' => 'new feedback', 'count' => Feedback::where('status', Feedback::STATUS_NEW)->count(), 'href' => '/admin/feedback'];
        }
        if ($user?->can('viewAny', ContactMessage::class)) {
            $items[] = ['label' => 'new contact messages', 'count' => ContactMessage::where('status', ContactMessage::STATUS_NEW)->count(), 'href' => '/admin/contact-messages'];
        }

        return array_values(array_filter($items, fn (array $item): bool => $item['count'] > 0));
    }

    /** The seasonal themes switch as an icon on the right of the card, for those who manage the calendar. */
    public function canSwitchSeasons(): bool
    {
        return (bool) auth()->user()?->can('system.settings.manage');
    }

    public function seasonsOn(): bool
    {
        return SeasonalThemes::switchedOn();
    }

    public function toggleSeasonalThemes(): void
    {
        abort_unless($this->canSwitchSeasons(), 403);
        SeasonalThemes::toggle();
    }

    /** @return list<array{label: string, icon: string, href: string, primary: bool, blank: bool}> */
    public function actions(): array
    {
        $user = auth()->user();

        return array_values(array_filter([
            $user?->can('create', Question::class) ? ['label' => 'New MCQ', 'icon' => 'heroicon-m-plus', 'href' => '/admin/questions?action=create', 'primary' => true, 'blank' => false] : null,
            $user?->can('viewAny', QuestionImport::class) ? ['label' => 'Bulk upload', 'icon' => 'heroicon-m-arrow-up-tray', 'href' => '/admin/question-imports', 'primary' => false, 'blank' => false] : null,
            ['label' => 'Student view', 'icon' => 'heroicon-m-arrow-top-right-on-square', 'href' => '/dashboard', 'primary' => false, 'blank' => true],
        ]));
    }
}
