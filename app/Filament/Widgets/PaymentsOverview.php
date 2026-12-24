<?php

namespace App\Filament\Widgets;

use App\Models\Subscription;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Top of Sales and payments → Subscriptions: requests waiting and card payments. The number of
 * running subscriptions is on the dashboard and the webhook's state on the Stripe webhook log, so
 * neither is repeated here.
 */
class PaymentsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $since = now()->subDays(30);
        $card = Subscription::query()->toBase()
            ->where('payment_provider', Subscription::PROVIDER_STRIPE)->whereNotNull('paid_at')->where('paid_at', '>=', $since)
            ->selectRaw('currency, COUNT(*) AS payments, COALESCE(SUM(amount), 0) AS total')->groupBy('currency')->get();
        $paid = $card->map(fn (object $row): string => match ((string) $row->currency) {
            'GBP' => '£', 'USD' => '$', 'EUR' => '€', default => $row->currency.' ',
        }.number_format((float) $row->total, 2))->implode(' + ');

        return [
            Stat::make('Waiting for activation', number_format(Subscription::where('status', Subscription::STATUS_PENDING)->count()))
                ->description('Manual requests: check the payment, then Activate')
                ->descriptionIcon('heroicon-m-inbox')->color('warning'),
            Stat::make('Card payments, last 30 days', $paid !== '' ? $paid : '£0.00')
                ->description(number_format((int) $card->sum('payments')).' payments through Stripe')
                ->descriptionIcon('heroicon-m-credit-card')->color('primary'),
        ];
    }
}
