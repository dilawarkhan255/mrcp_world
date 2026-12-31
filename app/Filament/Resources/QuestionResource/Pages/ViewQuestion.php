<?php

namespace App\Filament\Resources\QuestionResource\Pages;

use App\Filament\Resources\QuestionResource;
use App\Filament\Support\CrudActions;
use App\Models\Question;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/** An MCQ's own page: stem, options, answer, explanation, resources and student stats. */
class ViewQuestion extends ViewRecord
{
    protected static string $resource = QuestionResource::class;

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            CrudActions::backToList(QuestionResource::class),
            Actions\Action::make('previewAsStudent')->label('Preview as student')->icon('heroicon-o-device-phone-mobile')->color('gray')
                ->url(fn (Question $record): string => route('staff.question.preview', $record->id))->openUrlInNewTab(),
            Actions\EditAction::make(),
        ];
    }
}
