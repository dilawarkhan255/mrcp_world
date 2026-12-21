<?php

namespace App\Filament\Resources\HelpChatResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\HelpChatResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHelpChats extends ListRecords
{
    use UsesYajraTable;

    protected static string $resource = HelpChatResource::class;

    public function getSubheading(): string
    {
        return 'What visitors ask the help chat on the public pages, and the replies. No names, emails or IP addresses are kept; chats are deleted after 12 months.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
