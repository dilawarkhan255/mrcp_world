<?php

namespace App\Filament\Resources\StripeEventResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\StripeEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStripeEvents extends ListRecords
{
    use UsesYajraTable;

    protected static string $resource = StripeEventResource::class;

    public function getSubheading(): ?string
    {
        return config('services.stripe.webhook_secret')
            ? 'Every signed event Stripe sent to /stripe/webhook. A failed event is sent again by Stripe; the row counts the tries.'
            : 'The Stripe webhook is off: STRIPE_WEBHOOK_SECRET is not set on the server, so no events arrive yet.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
