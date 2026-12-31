<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;

/** /admin/profile with the staff member's own timezone: the dashboard greeting and the panel's dates use it (audit 2026-12-31). */
class EditProfile extends BaseEditProfile
{
    /** @return array<int|string, string|Form> */
    protected function getForms(): array
    {
        return [
            'form' => $this->form($this->makeForm()
                ->schema([
                    $this->getNameFormComponent(),
                    $this->getEmailFormComponent(),
                    Select::make('timezone')->label('Your timezone')->searchable()->required()
                        ->options(fn (): array => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                        ->in(DateTimeZone::listIdentifiers())
                        ->formatStateUsing(fn (): string => $this->user()->displayTimezone())
                        ->helperText('Dates and times in the admin panel are shown in this timezone.'),
                    $this->getPasswordFormComponent(),
                    $this->getPasswordConfirmationFormComponent(),
                ])
                ->operation('edit')
                ->model($this->getUser())
                ->statePath('data')
                ->inlineLabel(! static::isSimple())),
        ];
    }

    private function user(): User
    {
        /** @var User $user */
        $user = $this->getUser();

        return $user;
    }
}
