<?php

namespace App\Filament\Resources\ProtectionEventResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\ProtectionEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProtectionEvents extends ListRecords
{
    use UsesYajraTable;

    protected static string $resource = ProtectionEventResource::class;

    public function getSubheading(): ?string
    {
        return 'Suspicious actions by students on protected pages. Many events from one account may mean content is being shared; a leaked screenshot also carries the student\'s email and ID in its watermark.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
