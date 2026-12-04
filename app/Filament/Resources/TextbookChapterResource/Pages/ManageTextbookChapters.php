<?php

namespace App\Filament\Resources\TextbookChapterResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\TextbookChapterResource;
use App\Filament\Support\ContentImportUpload;
use App\Jobs\ImportTextbookHtml;
use App\Models\Category;
use App\Models\ContentImport;
use App\Models\Exam;
use App\Models\TextbookChapter;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

class ManageTextbookChapters extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = TextbookChapterResource::class;

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New chapter')->modalWidth(MaxWidth::FiveExtraLarge),
            Actions\Action::make('uploadHtml')
                ->label('Upload HTML')
                ->icon('heroicon-m-arrow-up-tray')
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()?->can('create', TextbookChapter::class) ?? false)
                ->modalHeading('Add chapters from an Extended Textbook HTML file')
                ->modalSubmitActionLabel('Upload')
                ->form([
                    Forms\Components\Select::make('exam_id')->label('Exam')
                        ->options(fn (): array => Exam::query()->whereNull('content_exam_id')->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->required()->live(),
                    Forms\Components\Select::make('category_id')->label('Subject for every chapter (optional)')
                        ->options(fn (Get $get): array => Category::query()->where('exam_id', $get('exam_id'))->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->helperText('Leave empty to take each chapter\'s subject from its part ("Part 4: Gastroenterology & hepatology").')
                        ->rules(fn (Get $get): array => [Rule::exists('categories', 'id')->where('exam_id', $get('exam_id'))]),
                    ContentImportUpload::field('Textbook HTML file(s)', 102400),
                    Forms\Components\Toggle::make('publish')->label('Publish the chapters straight away')->default(false)
                        ->helperText('Off: new chapters are drafts to check first. Chapters already published stay published.'),
                    Forms\Components\Placeholder::make('how')->label('How the file is read')->content(new HtmlString(
                        '<p>Each chapter becomes one textbook chapter: a section whose id starts with <code>chapter-</code>, or a heading such as "Chapter 12: Inflammatory bowel disease" with the text under it. '
                        .'Headings, lists, tables, diagrams and pictures inside the page are kept; menus, search boxes and scripts are left out. '
                        .'Uploading the same file again updates the same chapters. Up to 100 MB per file; reading runs in the background and you get a notification when it is done.</p>'
                    )),
                ])
                ->action(function (array $data): void {
                    $import = ContentImportUpload::record(ContentImport::TEXTBOOK, $data, ['category_id', 'publish']);
                    ImportTextbookHtml::dispatch($import->id)->afterCommit();
                    Notification::make()->success()->title('File queued')->body('The chapters are read in the background. You will get a notification when they are saved.')->send();
                }),
        ];
    }
}
