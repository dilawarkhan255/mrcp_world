<?php

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\SubscriptionResource;
use App\Filament\Widgets\PaymentsOverview;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSubscriptions extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = SubscriptionResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [PaymentsOverview::class];
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Grant access')
                ->mutateFormDataUsing(fn (array $data): array => SubscriptionResource::fillFromPlan($data)),
        ];
    }
}
