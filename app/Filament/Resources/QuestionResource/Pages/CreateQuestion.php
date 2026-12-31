<?php

namespace App\Filament\Resources\QuestionResource\Pages;

use App\Filament\Resources\QuestionResource;
use App\Filament\Support\CrudActions;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

/** New MCQ on its own page (was a very tall modal; audit 2026-12-31): sections, sticky Save, unsaved-changes warning. */
class CreateQuestion extends CreateRecord
{
    protected static string $resource = QuestionResource::class;

    public static bool $formActionsAreSticky = true;

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [CrudActions::backToList(QuestionResource::class)];
    }

    protected function getRedirectUrl(): string
    {
        return QuestionResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
