<?php

namespace App\Filament\Pages;

use App\Support\ContactDetails;
use App\Support\PublicCache;
use App\Support\SiteSettings;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * System → Contact details: the support email, phone and office address shown everywhere
 * (App\Support\ContactDetails). An empty field uses the value in .env.
 *
 * @property Form $form
 */
class ContactDetailsSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Contact details';

    protected static ?string $title = 'Contact details';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.contact-details';

    /** @var array<string, string|null> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.settings.manage') ?? false;
    }

    public static function getRoutePath(): string
    {
        return 'contact-details';
    }

    public function mount(): void
    {
        $this->form->fill(collect(ContactDetails::FIELDS)->keys()->mapWithKeys(fn (string $key): array => [$key => SiteSettings::string($key)])->all());
    }

    public function form(Form $form): Form
    {
        $env = function (string $key): string {
            $value = trim((string) config('legal.defaults.'.$key, config('legal.'.$key)));

            return str_starts_with($value, '[') ? '' : $value;
        };

        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Shown on the footer, Contact, About, Terms, Privacy, Refund policy and in emails')
                ->description('Leave a field empty to use the value from the server settings (.env). Only enter a mailbox that exists and is read.')
                ->schema([
                    Forms\Components\TextInput::make('contact_email')->label('Support email')->email()->maxLength(191)
                        ->placeholder(fn (): string => $env('email') ?: 'Not set'),
                    Forms\Components\TextInput::make('contact_phone')->label('Phone')->tel()->maxLength(40)
                        ->placeholder(fn (): string => $env('phone') ?: 'Not set')
                        ->helperText('Shown in international format, e.g. +92 313 4488339.'),
                    Forms\Components\Textarea::make('contact_address')->label('Office address')->rows(3)->maxLength(500)
                        ->placeholder(fn (): string => $env('address') ?: 'Not set'),
                ]),
        ]);
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Save')->submit('save')];
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $key => $value) {
            if (array_key_exists($key, ContactDetails::FIELDS)) {
                SiteSettings::setString($key, is_string($value) ? $value : null);
            }
        }
        PublicCache::flush();
        Notification::make()->success()->title('Contact details saved')->send();
    }
}
