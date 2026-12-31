<?php

namespace App\Filament\Resources\QuestionResource\Pages;

use App\Filament\Resources\QuestionResource;
use App\Filament\Support\CrudActions;
use App\Models\Question;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

/** Edit an MCQ on its own page (was a very tall modal; audit 2026-12-31): sections, sticky Save, unsaved-changes warning. */
class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    public static bool $formActionsAreSticky = true;

    /** The answer fields are hidden from arrays (answer secrecy), so the form gets them explicitly. */
    public const ANSWER_FIELDS = ['correct_option', 'explanation', 'key_points', 'mnemonics', 'references', 'youtube_url', 'youtube_links', 'image_links', 'image_search', 'image_search_sites', 'review_note'];

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            CrudActions::backToList(QuestionResource::class),
            Actions\Action::make('previewAsStudent')->label('Preview as student')->icon('heroicon-o-device-phone-mobile')->color('gray')
                ->url(fn (Question $record): string => route('staff.question.preview', $record->id))->openUrlInNewTab(),
            Actions\ViewAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Question $record */
        $record = $this->getRecord();

        return [...$data, ...$record->only(self::ANSWER_FIELDS)];
    }

    protected function getRedirectUrl(): ?string
    {
        return QuestionResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
