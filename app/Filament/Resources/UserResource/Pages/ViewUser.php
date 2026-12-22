<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Filament\Support\CrudActions;
use App\Models\User;
use App\Support\Impersonation;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

/** A user's own page: account, roles, subscriptions and activity. */
class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    /** The subscriptions list reads each row's Qbank and plan: load them with the record, not one query per row. */
    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load(['subscriptions' => fn ($query) => $query->with(['qbank:id,name', 'plan:id,name'])->latest('id')->limit(20)]);
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            CrudActions::backToList(UserResource::class),
            // Opens the student app as this student, read-only (App\Support\Impersonation).
            Actions\Action::make('viewAsStudent')->label('View as student')->icon('heroicon-o-eye')->color('info')
                ->visible(fn (User $record): bool => Impersonation::allowed(auth()->user(), $record))
                ->requiresConfirmation()
                ->modalHeading(fn (User $record): string => 'View the app as '.$record->name.'?')
                ->modalDescription('You will see the student app exactly as this student does. Nothing can be changed in their name while you look, and the visit is logged. Use "Return to the admin panel" in the yellow bar to come back.')
                ->modalSubmitActionLabel('View as student')
                ->action(function (User $record) {
                    /** @var User $admin */
                    $admin = auth()->user();

                    return redirect(Impersonation::startUrl($admin, $record));
                }),
            UserResource::resetDevicesAction(Actions\Action::class),
            UserResource::clearFlagAction(Actions\Action::class),
            Actions\EditAction::make()
                ->using(fn (User $record, array $data): User => UserResource::saveAccount($record, $data)),
        ];
    }
}
