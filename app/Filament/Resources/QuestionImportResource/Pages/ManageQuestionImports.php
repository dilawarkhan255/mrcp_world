<?php

namespace App\Filament\Resources\QuestionImportResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\QuestionImportResource;
use App\Jobs\ImportQuestions;
use App\Models\QuestionImport;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageQuestionImports extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = QuestionImportResource::class;

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('template')->label('Download CSV template')->url('/admin/mcq-template'),
            QuestionImportResource::uploadFileAction(),
            Actions\CreateAction::make()->label('Upload CSV / XLSX')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['user_id'] = auth()->id();

                    return $data;
                })
                ->after(function (QuestionImport $record) {
                    ImportQuestions::dispatch($record->id)->afterCommit();
                    Notification::make()->title($record->check_only ? 'Check queued' : 'Upload queued')
                        ->body($record->check_only ? 'The file is read in the background and nothing is saved. Open its report when it says "checked".' : 'The import worker processes this file in the background. Progress appears in this table.')
                        ->success()->send();
                }),
        ];
    }
}
