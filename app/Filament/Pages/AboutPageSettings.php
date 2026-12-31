<?php

namespace App\Filament\Pages;

use App\Support\AboutDetails;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * System → About page: the owner's qualifications and the MCQ reviewers shown on /about
 * (App\Support\AboutDetails). Left empty, the About page shows no such section.
 *
 * @property Form $form
 */
class AboutPageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'About page';

    protected static ?string $title = 'About page: qualifications and reviewers';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.contact-details';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.settings.manage') ?? false;
    }

    public static function getRoutePath(): string
    {
        return 'about-page';
    }

    public function mount(): void
    {
        $this->form->fill(['qualifications' => AboutDetails::qualifications(), 'reviewers' => AboutDetails::reviewers()]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Shown on the About page only when filled in')
                ->description('Enter only real details, with each person\'s permission. Nothing is shown while a field is empty.')
                ->schema([
                    Forms\Components\Textarea::make('qualifications')->label('Owner\'s qualifications')->rows(3)->maxLength(500)
                        ->placeholder('e.g. MBBS, MRCP (UK)')->helperText('Shown under "Owned by …".'),
                    Forms\Components\Repeater::make('reviewers')->label('MCQ reviewers')->defaultItems(0)->maxItems(20)->columns(2)
                        ->addActionLabel('Add a reviewer')->reorderable()
                        ->schema([
                            Forms\Components\TextInput::make('name')->required()->maxLength(120),
                            Forms\Components\TextInput::make('role')->label('Qualifications and role')->maxLength(160)->placeholder('e.g. Consultant physician, MRCP (UK)'),
                        ]),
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
        $state = $this->form->getState();
        AboutDetails::save(is_string($state['qualifications'] ?? null) ? $state['qualifications'] : null, array_values((array) ($state['reviewers'] ?? [])));
        Notification::make()->success()->title('About page details saved')->send();
    }
}
