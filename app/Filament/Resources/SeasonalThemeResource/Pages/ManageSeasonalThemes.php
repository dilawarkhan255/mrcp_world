<?php

namespace App\Filament\Resources\SeasonalThemeResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\SeasonalThemeResource;
use App\Support\SeasonalThemes;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSeasonalThemes extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = SeasonalThemeResource::class;

    public function getSubheading(): string
    {
        if (! SeasonalThemes::enabled()) {
            return 'Seasonal themes are OFF: the public pages have their normal look. The calendar below is kept; turn them on to use it again.';
        }
        $today = SeasonalThemes::current();

        return $today === null
            ? 'No seasonal theme today: the public pages have their normal look.'
            : 'Today the public pages show: '.$today['name'].'. Practice screens and the admin panel never change.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        $on = SeasonalThemes::switchedOn();

        return [
            // One switch for the whole calendar: off hides every theme, on brings back the dates as they are.
            Actions\Action::make('toggleSeasonalThemes')
                ->label($on ? 'Seasonal themes: ON' : 'Seasonal themes: OFF')
                ->icon($on ? 'heroicon-o-sparkles' : 'heroicon-o-no-symbol')
                ->color($on ? 'success' : 'gray')
                ->tooltip($on ? 'Click to turn every seasonal theme off' : 'Click to turn the seasonal themes back on')
                ->action(fn () => SeasonalThemes::toggle()),
            Actions\CreateAction::make(),
        ];
    }
}
