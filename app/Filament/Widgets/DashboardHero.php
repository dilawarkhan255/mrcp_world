<?php

namespace App\Filament\Widgets;

use App\Models\ContactMessage;
use App\Models\Feedback;
use App\Models\PracticeItem;
use App\Models\Question;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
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

    /** The admin's own timezone (profile), else UK time. */
    public function timezone(): string
    {
        return auth()->user()?->displayTimezone() ?? 'Europe/London';
    }

    public function greeting(): string
    {
        $hour = (int) now($this->timezone())->format('G');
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
            $figures[] = ['label' => 'Answers today', 'value' => number_format(PracticeItem::where('answered_at', '>=', now($this->timezone())->startOfDay()->utc())->count()), 'hint' => 'MCQs answered since midnight', 'href' => null];
        }
        if ($user?->can('viewAny', Subscription::class)) {
            $figures[] = ['label' => 'Active subscriptions', 'value' => number_format(Subscription::query()->current()->count()),
                'hint' => number_format(Subscription::query()->current()->where('ends_at', '<=', now()->addDays(14))->count()).' end within 14 days', 'href' => '/admin/subscriptions'];
        }

        return $figures;
    }

    /**
     * Needs attention (first on the dashboard, audit 2026-12-31): what waits for a person, each
     * linking to its filtered list; only the lines with something in them.
     *
     * @return list<array{label: string, count: int, href: string}>
     */
    public function waiting(): array
    {
        $user = auth()->user();
        $items = [];
        if ($user?->can('viewAny', Question::class)) {
            $items[] = ['label' => 'MCQs flagged for review', 'count' => Question::where('needs_review', true)->count(), 'href' => '/admin/questions?tableFilters[needs_review][value]=1'];
            $items[] = ['label' => 'drafts', 'count' => Question::where('is_published', false)->count(), 'href' => '/admin/questions?tableFilters[is_published][value]=0'];
        }
        if ($user?->can('viewAny', ContactMessage::class)) {
            $items[] = ['label' => 'new contact messages', 'count' => ContactMessage::where('status', ContactMessage::STATUS_NEW)->count(), 'href' => '/admin/contact-messages?tableFilters[status][value]='.ContactMessage::STATUS_NEW];
        }
        if ($user?->can('viewAny', Feedback::class)) {
            $items[] = ['label' => 'new feedback', 'count' => Feedback::where('status', Feedback::STATUS_NEW)->count(), 'href' => '/admin/feedback?tableFilters[status][value]='.Feedback::STATUS_NEW];
        }
        if ($user?->can('viewAny', Subscription::class)) {
            $items[] = ['label' => 'subscription requests', 'count' => Subscription::where('status', Subscription::STATUS_PENDING)->count(), 'href' => '/admin/subscriptions?tableFilters[status][value]='.Subscription::STATUS_PENDING];
            $items[] = ['label' => 'subscriptions ending within 14 days', 'count' => Subscription::query()->current()->where('ends_at', '<=', now()->addDays(14))->count(), 'href' => '/admin/subscriptions?tableFilters[expiring][isActive]=1'];
            // Card payments started in the last 7 days and not finished after an hour (Stripe sends no money for them).
            $items[] = ['label' => 'unfinished card payments (7 days)', 'count' => Subscription::where('status', Subscription::STATUS_CHECKOUT)
                ->whereBetween('created_at', [now()->subDays(7), now()->subHour()])->count(), 'href' => '/admin/subscriptions?tableFilters[status][value]='.Subscription::STATUS_CHECKOUT];
        }
        if ($user?->can('viewAny', StripeEvent::class)) {
            $items[] = ['label' => 'failed payment events (7 days)', 'count' => StripeEvent::where('status', StripeEvent::STATUS_FAILED)->where('created_at', '>=', now()->subDays(7))->count(),
                'href' => '/admin/stripe-events?tableFilters[status][value]='.StripeEvent::STATUS_FAILED];
        }

        return array_values(array_filter($items, fn (array $item): bool => $item['count'] > 0));
    }

    /** @return list<array{label: string, icon: string, href: string, primary: bool, blank: bool}> */
    public function actions(): array
    {
        $user = auth()->user();

        return array_values(array_filter([
            $user?->can('create', Question::class) ? ['label' => 'New MCQ', 'icon' => 'heroicon-m-plus', 'href' => '/admin/questions/create', 'primary' => true, 'blank' => false] : null,
            ['label' => 'Student view', 'icon' => 'heroicon-m-arrow-top-right-on-square', 'href' => '/dashboard', 'primary' => false, 'blank' => true],
        ]));
    }
}
