<?php

namespace App\Services;

use App\Models\Subscription;
use App\Support\VisitorCountry;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for Sales and payments → Sales (App\Filament\Pages\Sales), from the site's own
 * records only. A sale is a subscription that was activated (card payment or a manual payment
 * an admin activated) and is not free access: "Granted by admin" and "Referral reward" rows are
 * counted apart, never as revenue. Revenue is the amount paid (after any discount code); refunds
 * come from stripe_refunds. Days are UTC. Stripe's own dashboard stays the record of money paid
 * out (its fees are taken there).
 */
class SalesReport
{
    /** Period keys => labels. */
    public const PERIODS = [
        'today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', 'month' => 'This month',
        'last-month' => 'Last month', '90' => 'Last 90 days', '365' => 'Last 12 months', 'all' => 'All time',
    ];

    /** Payment references of free access: counted apart, never as sales. */
    public const FREE_REFERENCES = ['Granted by admin', 'Referral reward'];

    /** @return array{0: Carbon|null, 1: Carbon} Start (null = all time) and end of a period. */
    public static function range(string $period): array
    {
        $now = now();

        return match ($period) {
            'today' => [$now->copy()->startOfDay(), $now],
            '7', '30', '90', '365' => [$now->copy()->startOfDay()->subDays((int) $period - 1), $now],
            'month' => [$now->copy()->startOfMonth(), $now],
            'last-month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            default => [null, $now],
        };
    }

    /**
     * The sales of a period with what the page needs, oldest first.
     *
     * @return Collection<int, \stdClass> One row per sale: subscription id, user_id, activated_at, amount, currency, discount_amount,
     *                                    promotion_code, stripe_payment_intent, payment_provider, qbank, plan, name, email, country.
     */
    public function sales(?Carbon $from, Carbon $to): Collection
    {
        return $this->base()
            ->when($from !== null, fn ($query) => $query->where('subscriptions.activated_at', '>=', $from))
            ->where('subscriptions.activated_at', '<=', $to)
            ->leftJoin('users', 'users.id', '=', 'subscriptions.user_id')
            ->leftJoin('qbanks', 'qbanks.id', '=', 'subscriptions.qbank_id')
            ->leftJoin('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->orderBy('subscriptions.activated_at')->orderBy('subscriptions.id')
            ->get([
                'subscriptions.id', 'subscriptions.user_id', 'subscriptions.activated_at', 'subscriptions.amount', 'subscriptions.currency',
                'subscriptions.discount_amount', 'subscriptions.promotion_code', 'subscriptions.stripe_payment_intent', 'subscriptions.payment_provider',
                'qbanks.name as qbank', 'plans.name as plan', 'users.name', 'users.email', 'users.signup_country as country',
            ]);
    }

    /**
     * Everything the page shows for a period.
     *
     * @return array{totals: array{sales: int, revenue: float, discounts: float, refunds: float, refunded: int, net: float, average: float, new: int, renewals: int},
     *     quick: array{today: float, month: float, all: float},
     *     chart: list<array{label: string, revenue: float, sales: int}>, chart_by: string,
     *     qbanks: list<array{label: string, sales: int, revenue: float}>, plans: list<array{label: string, sales: int, revenue: float}>,
     *     codes: list<array{label: string, sales: int, revenue: float, discount: float}>, countries: list<array{label: string, sales: int, revenue: float}>,
     *     free: array{admin: int, referral: int}, recent: list<array<string, mixed>>, currency: string}
     */
    public function report(string $period): array
    {
        [$from, $to] = self::range($period);
        $sales = $this->sales($from, $to);
        $refunds = $this->refunds($sales);
        $earlier = $this->earlierBuyers($sales, $from);

        $revenue = round((float) $sales->sum(fn ($sale): float => (float) $sale->amount), 2);
        $refunded = round(array_sum($refunds), 2);
        $new = $sales->filter(function ($sale) use (&$earlier): bool {
            $first = ! isset($earlier[$sale->user_id]);
            $earlier[$sale->user_id] = true;

            return $first;
        })->count();

        return [
            'totals' => [
                'sales' => $sales->count(),
                'revenue' => $revenue,
                'discounts' => round((float) $sales->sum(fn ($sale): float => (float) $sale->discount_amount), 2),
                'refunds' => $refunded,
                'refunded' => count(array_filter($refunds)),
                'net' => round($revenue - $refunded, 2),
                'average' => $sales->isEmpty() ? 0.0 : round($revenue / $sales->count(), 2),
                'new' => $new,
                'renewals' => $sales->count() - $new,
            ],
            'quick' => [
                'today' => $this->revenueSince(now()->startOfDay()),
                'month' => $this->revenueSince(now()->startOfMonth()),
                'all' => $this->revenueSince(null),
            ],
            ...$this->chart($sales, $from, $to),
            'qbanks' => $this->groupBy($sales, fn ($sale): string => (string) ($sale->qbank ?? 'Unknown')),
            'plans' => $this->groupBy($sales, fn ($sale): string => trim(($sale->qbank ? $sale->qbank.' · ' : '').($sale->plan ?? 'No plan'))),
            'codes' => $this->codes($sales),
            'countries' => $this->groupBy($sales, fn ($sale): string => VisitorCountry::name($sale->country)),
            'free' => $this->free($from, $to),
            'recent' => $sales->sortByDesc('activated_at')->take(15)->map(fn ($sale): array => [
                'date' => Carbon::parse($sale->activated_at)->format('j M Y, H:i'),
                'name' => (string) ($sale->name ?? 'Deleted account'),
                'email' => (string) ($sale->email ?? ''),
                'qbank' => (string) ($sale->qbank ?? ''),
                'plan' => (string) ($sale->plan ?? ''),
                'amount' => (float) $sale->amount,
                'code' => $sale->promotion_code,
                'method' => $sale->payment_provider === Subscription::PROVIDER_STRIPE ? 'Card' : 'Manual',
                'refunded' => ($refunds[$sale->id] ?? 0) > 0,
            ])->values()->all(),
            'currency' => (string) ($sales->first()->currency ?? 'GBP'),
        ];
    }

    /**
     * The sales of a period as CSV rows (header first), for the download.
     *
     * @return list<list<string>>
     */
    public function csv(string $period): array
    {
        [$from, $to] = self::range($period);
        $sales = $this->sales($from, $to);
        $refunds = $this->refunds($sales);
        $rows = [['Date (UTC)', 'Student', 'Email', 'Country', 'Qbank', 'Plan', 'Method', 'Amount paid', 'Discount', 'Discount code', 'Currency', 'Refunded']];
        foreach ($sales as $sale) {
            $rows[] = [
                Carbon::parse($sale->activated_at)->format('Y-m-d H:i'), (string) $sale->name, (string) $sale->email,
                VisitorCountry::name($sale->country), (string) $sale->qbank, (string) $sale->plan,
                $sale->payment_provider === Subscription::PROVIDER_STRIPE ? 'Card' : 'Manual',
                number_format((float) $sale->amount, 2, '.', ''), number_format((float) $sale->discount_amount, 2, '.', ''),
                (string) $sale->promotion_code, strtoupper((string) ($sale->currency ?? 'GBP')),
                number_format($refunds[$sale->id] ?? 0, 2, '.', ''),
            ];
        }

        return $rows;
    }

    /** @return Builder Activated subscriptions that are not free access. */
    private function base()
    {
        return DB::table('subscriptions')->whereNotNull('subscriptions.activated_at')
            ->where(fn ($query) => $query->whereNull('subscriptions.payment_reference')->orWhereNotIn('subscriptions.payment_reference', self::FREE_REFERENCES));
    }

    private function revenueSince(?Carbon $from): float
    {
        return round((float) $this->base()->when($from !== null, fn ($query) => $query->where('subscriptions.activated_at', '>=', $from))
            ->sum('subscriptions.amount'), 2);
    }

    /**
     * Refunded amounts by subscription id (card payments only).
     *
     * @param  Collection<int, \stdClass>  $sales
     * @return array<int, float>
     */
    private function refunds(Collection $sales): array
    {
        $intents = $sales->pluck('stripe_payment_intent')->filter()->unique()->values();
        if ($intents->isEmpty()) {
            return [];
        }
        $refunded = [];
        foreach ($intents->chunk(500) as $chunk) {
            DB::table('stripe_refunds')->whereIn('payment_intent', $chunk->all())->get(['payment_intent', 'amount_refunded'])
                ->each(function ($row) use (&$refunded): void {
                    $refunded[(string) $row->payment_intent] = (int) $row->amount_refunded / 100;
                });
        }
        $bySale = [];
        foreach ($sales as $sale) {
            if ($sale->stripe_payment_intent !== null && isset($refunded[$sale->stripe_payment_intent])) {
                $bySale[(int) $sale->id] = round((float) $refunded[$sale->stripe_payment_intent], 2);
            }
        }

        return $bySale;
    }

    /**
     * Students who already bought before the period (their sales in it are renewals).
     *
     * @param  Collection<int, \stdClass>  $sales
     * @return array<int, true>
     */
    private function earlierBuyers(Collection $sales, ?Carbon $from): array
    {
        if ($from === null || $sales->isEmpty()) {
            return [];
        }
        $earlier = [];
        foreach ($sales->pluck('user_id')->unique()->chunk(500) as $chunk) {
            foreach ($this->base()->whereIn('subscriptions.user_id', $chunk->all())->where('subscriptions.activated_at', '<', $from)
                ->distinct()->pluck('subscriptions.user_id') as $id) {
                $earlier[(int) $id] = true;
            }
        }

        return $earlier;
    }

    /**
     * Revenue by day (up to 92 days) or by month.
     *
     * @param  Collection<int, \stdClass>  $sales
     * @return array{chart: list<array{label: string, revenue: float, sales: int}>, chart_by: string}
     */
    private function chart(Collection $sales, ?Carbon $from, Carbon $to): array
    {
        $start = $from ?? ($sales->isEmpty() ? $to->copy()->startOfMonth() : Carbon::parse($sales->first()->activated_at));
        $daily = $start->diffInDays($to) <= 92;
        $key = fn (Carbon $date): string => $daily ? $date->toDateString() : $date->format('Y-m');
        $buckets = [];
        for ($day = $daily ? $start->copy()->startOfDay() : $start->copy()->startOfMonth(); $day->lte($to); $daily ? $day->addDay() : $day->addMonthNoOverflow()) {
            $buckets[$key($day)] = ['label' => $daily ? $day->format('j M') : $day->format('M Y'), 'revenue' => 0.0, 'sales' => 0];
        }
        foreach ($sales as $sale) {
            $bucket = $key(Carbon::parse($sale->activated_at));
            if (isset($buckets[$bucket])) {
                $buckets[$bucket]['revenue'] = round($buckets[$bucket]['revenue'] + (float) $sale->amount, 2);
                $buckets[$bucket]['sales']++;
            }
        }

        return ['chart' => array_values($buckets), 'chart_by' => $daily ? 'day' : 'month'];
    }

    /**
     * @param  Collection<int, \stdClass>  $sales
     * @param  \Closure(object): string  $label
     * @return list<array{label: string, sales: int, revenue: float}>
     */
    private function groupBy(Collection $sales, \Closure $label): array
    {
        return $sales->groupBy($label)->map(fn (Collection $group, string $name): array => [
            'label' => $name, 'sales' => $group->count(), 'revenue' => round((float) $group->sum(fn ($sale): float => (float) $sale->amount), 2),
        ])->sortByDesc('revenue')->values()->all();
    }

    /**
     * @param  Collection<int, \stdClass>  $sales
     * @return list<array{label: string, sales: int, revenue: float, discount: float}>
     */
    private function codes(Collection $sales): array
    {
        return $sales->filter(fn ($sale): bool => (float) $sale->discount_amount > 0 || filled($sale->promotion_code))
            ->groupBy(fn ($sale): string => (string) ($sale->promotion_code ?: 'Code not recorded'))
            ->map(fn (Collection $group, string $code): array => [
                'label' => $code, 'sales' => $group->count(),
                'revenue' => round((float) $group->sum(fn ($sale): float => (float) $sale->amount), 2),
                'discount' => round((float) $group->sum(fn ($sale): float => (float) $sale->discount_amount), 2),
            ])->sortByDesc('sales')->values()->all();
    }

    /** @return array{admin: int, referral: int} Free access activated in the period. */
    private function free(?Carbon $from, Carbon $to): array
    {
        $counts = DB::table('subscriptions')->whereNotNull('activated_at')->whereIn('payment_reference', self::FREE_REFERENCES)
            ->when($from !== null, fn ($query) => $query->where('activated_at', '>=', $from))->where('activated_at', '<=', $to)
            ->groupBy('payment_reference')->selectRaw('payment_reference, COUNT(*) as total')->pluck('total', 'payment_reference');

        return ['admin' => (int) ($counts['Granted by admin'] ?? 0), 'referral' => (int) ($counts['Referral reward'] ?? 0)];
    }
}
