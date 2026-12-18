<?php

namespace App\Filament\Pages;

use App\Models\SiteVisit;
use App\Models\Subscription;
use App\Models\User;
use App\Support\VisitorCountry;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Where visitors come from and whether they subscribe (App\Http\Middleware\RecordVisit):
 * visits by country, source, first page and device, with the sign-ups and new subscribers
 * of the accounts made from them. Counted once per visitor a day; no IP addresses.
 */
class Visitors extends Page
{
    public const PERIODS = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'Users and billing';

    protected static ?string $navigationLabel = 'Visitors';

    protected static ?string $title = 'Visitors';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.visitors';

    public int $days = 30;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('billing.users.view') ?? false;
    }

    public function getSubheading(): string
    {
        return 'Where visitors come from and whether they subscribe. One visit per visitor a day; no IP addresses are kept.';
    }

    public function updatedDays(): void
    {
        $this->days = array_key_exists($this->days, self::PERIODS) ? $this->days : 30;
    }

    /** UTC days, today included. */
    private function from(): Carbon
    {
        $days = array_key_exists($this->days, self::PERIODS) ? $this->days : 30;

        return now()->startOfDay()->subDays($days - 1);
    }

    /** @return Builder<SiteVisit> */
    private function visits(): Builder
    {
        return SiteVisit::query()->where('visited_on', '>=', $this->from()->toDateString());
    }

    /** @return Builder<User> */
    private function signups(): Builder
    {
        return User::role('student')->where('users.created_at', '>=', $this->from());
    }

    /**
     * Accounts whose first activation (card payment or admin) falls in the period.
     *
     * @return Builder<User>
     */
    private function subscribers(): Builder
    {
        $from = $this->from();

        return User::query()->whereIn('users.id', Subscription::query()->select('user_id')->whereNotNull('activated_at')
            ->groupBy('user_id')->havingRaw('MIN(activated_at) >= ?', [$from]));
    }

    /** @return array{visits: int, signups: int, subscribers: int, conversion: string, since: string|null} */
    public function totals(): array
    {
        $visits = $this->visits()->count();
        $subscribers = $this->subscribers()->count();
        $first = SiteVisit::query()->min('visited_on');

        return [
            'visits' => $visits,
            'signups' => $this->signups()->count(),
            'subscribers' => $subscribers,
            'conversion' => $visits > 0 ? number_format($subscribers / $visits * 100, 1).'%' : '—',
            'since' => $first !== null ? Carbon::parse((string) $first)->format('j M Y') : null,
        ];
    }

    /**
     * Visits, sign-ups and new subscribers by country.
     *
     * @return list<array{key: string|null, label: string, flag: string, visits: int, signups: int, subscribers: int, conversion: string}>
     */
    public function byCountry(): array
    {
        return $this->breakdown('country', 'signup_country', fn (?string $code): array => ['label' => VisitorCountry::name($code), 'flag' => $code ?? '?']);
    }

    /** @return list<array{key: string|null, label: string, flag: string, visits: int, signups: int, subscribers: int, conversion: string}> */
    public function bySource(): array
    {
        return $this->breakdown('source', 'signup_source', fn (?string $source): array => ['label' => $source ?? 'Unknown', 'flag' => '']);
    }

    /** @return list<array{label: string, visits: int}> */
    public function topPages(): array
    {
        return $this->visits()->select('landing_path', DB::raw('COUNT(*) as total'))->groupBy('landing_path')
            ->orderByDesc('total')->limit(10)->get()
            ->map(fn (SiteVisit $row): array => ['label' => (string) $row->landing_path, 'visits' => (int) $row->getAttribute('total')])->all();
    }

    /** @return list<array{label: string, visits: int}> */
    public function devices(): array
    {
        return $this->visits()->select('device', DB::raw('COUNT(*) as total'))->groupBy('device')->orderByDesc('total')->get()
            ->map(fn (SiteVisit $row): array => ['label' => ucfirst((string) $row->device), 'visits' => (int) $row->getAttribute('total')])->all();
    }

    /**
     * Visits per day, for the bar chart.
     *
     * @return list<array{day: string, label: string, visits: int}>
     */
    public function daily(): array
    {
        $counts = $this->visits()->select('visited_on', DB::raw('COUNT(*) as total'))->groupBy('visited_on')->get()
            ->mapWithKeys(fn (SiteVisit $row): array => [$row->visited_on->toDateString() => (int) $row->getAttribute('total')]);
        $days = [];
        for ($day = $this->from()->copy(); $day->lte(now()); $day->addDay()) {
            $days[] = ['day' => $day->toDateString(), 'label' => $day->format('j M'), 'visits' => (int) ($counts[$day->toDateString()] ?? 0)];
        }

        return $days;
    }

    /**
     * @param  \Closure(string|null): array{label: string, flag: string}  $describe
     * @return list<array{key: string|null, label: string, flag: string, visits: int, signups: int, subscribers: int, conversion: string}>
     */
    private function breakdown(string $visitColumn, string $userColumn, \Closure $describe): array
    {
        $count = fn (Builder $query, string $column): array => $query->select($column.' as k', DB::raw('COUNT(*) as total'))->groupBy($column)
            ->get()->mapWithKeys(fn ($row): array => [(string) ($row->getAttribute('k') ?? '') => (int) $row->getAttribute('total')])->all();
        $visits = $count($this->visits(), $visitColumn);
        $signups = $count($this->signups(), 'users.'.$userColumn);
        $subscribers = $count($this->subscribers(), 'users.'.$userColumn);

        $rows = [];
        foreach (array_unique([...array_keys($visits), ...array_keys($signups), ...array_keys($subscribers)]) as $key) {
            $key = (string) $key;
            $code = $key === '' ? null : $key;
            $v = $visits[$key] ?? 0;
            $s = $subscribers[$key] ?? 0;
            $rows[] = ['key' => $code, ...$describe($code), 'visits' => $v, 'signups' => $signups[$key] ?? 0, 'subscribers' => $s,
                'conversion' => $v > 0 ? number_format($s / $v * 100, 1).'%' : '—'];
        }
        usort($rows, fn (array $a, array $b): int => [$b['visits'], $b['signups'], $b['subscribers']] <=> [$a['visits'], $a['signups'], $a['subscribers']]);

        return array_slice($rows, 0, 40);
    }
}
