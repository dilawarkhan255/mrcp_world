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
        $today = SeasonalThemes::current();

        return $today === null
            ? 'No seasonal theme today: the public pages have their normal look.'
            : 'Today the public pages show: '.$today['name'].'. Practice screens and the admin panel never change.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
