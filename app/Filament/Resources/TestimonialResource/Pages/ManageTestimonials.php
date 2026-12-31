<?php

namespace App\Filament\Resources\TestimonialResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\TestimonialResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageTestimonials extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = TestimonialResource::class;

    public function getSubheading(): string
    {
        return 'Published reviews appear on the home page; with none, the reviews section is hidden.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New review')];
    }
}
