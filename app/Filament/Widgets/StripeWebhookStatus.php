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

        return [
            Stat::make('Stripe webhook', $health['label'])
                ->description($health['description'])
                ->descriptionIcon('heroicon-m-signal')->color($health['color']),
            Stat::make('Card payments', $card ? 'On (Stripe)' : 'Off')
                ->description($card ? 'Students pay by card on Stripe Checkout' : 'STRIPE_SECRET is not set: payment requests are manual')
                ->descriptionIcon('heroicon-m-credit-card')->color($card ? 'success' : 'gray'),
            Stat::make('Last test event', $test?->updated_at?->diffForHumans() ?? 'Not sent yet')
                ->description('"Send test event" checks the site side: the URL and the secret')
                ->descriptionIcon('heroicon-m-beaker')->color($test !== null ? 'success' : 'gray'),
            Stat::make('Problems', $health['rejected_24h'].' rejected · '.$health['failed_7d'].' failed')
                ->description('Rejected: wrong signing secret (24 h). Failed: an error while handling an event (7 days).')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($health['rejected_24h'] + $health['failed_7d'] > 0 ? 'danger' : 'gray'),
        ];
    }
}
