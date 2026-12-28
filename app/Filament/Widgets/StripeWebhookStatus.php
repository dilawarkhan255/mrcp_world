<?php

namespace App\Filament\Widgets;

use App\Support\CardPayments;
use App\Support\StripeWebhookHealth;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Top of Sales and payments → Stripe webhook log: does the webhook work, at a glance. */
class StripeWebhookStatus extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $health = StripeWebhookHealth::check();
        $card = CardPayments::provider() !== null;
        $test = $health['last_test'];

        $problems = $health['rejected_24h'] + $health['failed_7d'];

        // Short lines under each figure, the icon on its tile (like the dashboard's cards).
        return [
            Stat::make('Stripe webhook', $health['label'])
                ->icon('heroicon-o-signal')
                ->description($health['description'])->color($health['color']),
            Stat::make('Card payments', $card ? 'On' : 'Off')
                ->icon('heroicon-o-credit-card')
                ->description($card ? 'Stripe Checkout' : 'STRIPE_SECRET is not set: payments are manual')->color($card ? 'success' : 'gray'),
            Stat::make('Last test event', $test?->updated_at?->diffForHumans() ?? 'Not sent yet')
                ->icon('heroicon-o-beaker')
                ->description('Checks the URL and the signing secret')->color($test !== null ? 'success' : 'gray'),
            Stat::make('Problems', $problems === 0 ? 'None' : number_format($problems))
                ->icon('heroicon-o-exclamation-triangle')
                ->description($health['rejected_24h'].' rejected (24 h) · '.$health['failed_7d'].' failed (7 days)')
                ->color($problems > 0 ? 'danger' : 'gray'),
        ];
    }
}
