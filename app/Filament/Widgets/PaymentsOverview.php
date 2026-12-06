<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\StripeEventResource;
use App\Models\StripeEvent;
use App\Models\Subscription;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/** Top of Users and billing → Subscriptions: access running now, requests waiting, card payments and the webhook. */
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
        $failed = StripeEvent::where('status', StripeEvent::STATUS_FAILED)->where('created_at', '>=', now()->subDays(7))->count();
        $lastEvent = StripeEvent::max('updated_at');

        return [
            Stat::make('Access running now', number_format(Subscription::query()->current()->count()))
                ->description(number_format(Subscription::query()->current()->where('ends_at', '<=', now()->addDays(14))->count()).' end within 14 days')
                ->descriptionIcon('heroicon-m-clock')->color('success'),
            Stat::make('Waiting for activation', number_format(Subscription::where('status', Subscription::STATUS_PENDING)->count()))
                ->description('Manual requests: check the payment, then Activate')
                ->descriptionIcon('heroicon-m-inbox')->color('warning'),
            Stat::make('Card payments, last 30 days', $paid !== '' ? $paid : '£0.00')
                ->description(number_format((int) $card->sum('payments')).' payments through Stripe')
                ->descriptionIcon('heroicon-m-credit-card')->color('primary'),
            Stat::make('Stripe webhook', config('services.stripe.webhook_secret') ? ($failed > 0 ? $failed.' failed (7 days)' : 'Working') : 'Off')
                ->description($lastEvent ? 'Last event '.Carbon::parse($lastEvent)->diffForHumans() : 'No events received yet')
                ->descriptionIcon('heroicon-m-signal')->color($failed > 0 ? 'danger' : 'gray')
                ->url(StripeEventResource::getUrl()),
        ];
    }
}
