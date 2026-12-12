<?php

namespace App\Filament\Resources\StripeEventResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\StripeEventResource;
use App\Filament\Widgets\StripeWebhookStatus;
use App\Support\StripeWebhookHealth;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListStripeEvents extends ListRecords
{
    use UsesYajraTable;

    protected static string $resource = StripeEventResource::class;

    public function getTitle(): string
    {
        return 'Stripe webhook log';
    }

    public function getSubheading(): ?string
    {
        return config('services.stripe.webhook_secret')
            ? 'Every event that reached /stripe/webhook. Processed and ignored events came from Stripe with a valid signature; rejected ones had a wrong signature; a failed event is sent again by Stripe and the row counts the tries.'
            : 'The Stripe webhook is off: STRIPE_WEBHOOK_SECRET is not set on the server, so no events arrive yet.';
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [StripeWebhookStatus::class];
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sendTest')->label('Send test event')->icon('heroicon-o-beaker')
                ->modalHeading('Send a test event to the webhook')
                ->modalDescription('The site sends a signed test event to its own webhook URL over the internet, the way Stripe does. It checks the URL and the signing secret. It cannot check that Stripe itself sends events: for that, make a payment or open the endpoint in Stripe.')
                ->modalSubmitActionLabel('Send')
                ->visible(fn (): bool => filled(config('services.stripe.webhook_secret')))
                ->action(function (): void {
                    $result = StripeWebhookHealth::sendTest();
                    $notification = Notification::make()->title($result['ok'] ? 'Test event received' : 'Test event failed')->body($result['message']);
                    ($result['ok'] ? $notification->success() : $notification->danger())->send();
                }),
        ];
    }
}
