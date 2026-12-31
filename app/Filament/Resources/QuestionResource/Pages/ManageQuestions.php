<?php

namespace App\Filament\Resources\QuestionResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\QuestionImportResource;
use App\Filament\Resources\QuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageQuestions extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = QuestionResource::class;

    /** Old links to /admin/questions?action=create open the New MCQ page. */
    public function mount(): void
    {
        if (request()->query('action') === 'create') {
            $this->redirect(QuestionResource::getUrl('create'));

            return;
        }

        parent::mount();
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New MCQ'),
            QuestionImportResource::uploadFileAction(),
            Actions\Action::make('bulkImport')->label('Bulk upload MCQs')->icon('heroicon-m-arrow-up-tray')->color('gray')->url('/admin/question-imports'),
        ];
    }
}
