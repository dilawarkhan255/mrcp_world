<?php

namespace App\Filament\Resources\AtlasImageResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\AtlasImageResource;
use App\Filament\Support\ContentImportUpload;
use App\Jobs\ImportAtlasHtml;
use App\Models\AtlasImage;
use App\Models\ContentImport;
use App\Models\Qbank;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ManageAtlasImages extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = AtlasImageResource::class;

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add image'),
            Actions\Action::make('bulkUpload')
                ->label('Bulk upload')
                ->icon('heroicon-m-arrow-up-tray')
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()?->can('create', AtlasImage::class) ?? false)
                ->modalDescription('Upload up to 50 images at a time. Each becomes an unpublished draft titled from its file name; add the diagnosis and check the copyright before publishing.')
                ->form([
                    AtlasImageResource::upload('files', multiple: true)->label('Images')->required(),
                    Forms\Components\Hidden::make('original_names'),
                    Forms\Components\TextInput::make('subject')->maxLength(100),
                    ...AtlasImageResource::copyrightFields(),
                ])
                ->action(function (array $data): void {
                    $names = (array) ($data['original_names'] ?? []);
                    $count = DB::transaction(function () use ($data, $names): int {
                        $count = 0;
                        foreach ((array) $data['files'] as $path) {
                            $original = (string) ($names[$path] ?? pathinfo((string) $path, PATHINFO_FILENAME));
                            $title = Str::of(pathinfo($original, PATHINFO_FILENAME))->replace(['_', '-'], ' ')->squish()->title()->limit(255, '')->toString() ?: 'Untitled image';
                            AtlasImage::create([
                                'title' => $title, 'image_path' => (string) $path, 'subject' => $data['subject'] ?? null,
                                'source_name' => $data['source_name'] ?? null, 'source_url' => $data['source_url'] ?? null,
                                'license' => $data['license'] ?? 'unknown', 'attribution' => $data['attribution'] ?? null,
                                'copyright_confirmed' => false, 'is_published' => false,
                            ]);
                            $count++;
                        }

                        return $count;
                    });
                    Notification::make()->success()->title($count.' images added as drafts')->body('Confirm the copyright of each image before publishing.')->send();
                }),
            Actions\Action::make('uploadHtml')
                ->label('Upload HTML')
                ->icon('heroicon-m-document-arrow-up')
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()?->can('create', AtlasImage::class) ?? false)
                ->modalHeading('Add images from an Image Atlas HTML file')
                ->modalSubmitActionLabel('Upload')
                ->form([
                    ContentImportUpload::field('Image Atlas HTML file(s)', 524288),
                    Forms\Components\Select::make('qbank_id')->label('Qbank')->options(fn (): array => Qbank::query()->orderBy('id')->pluck('name', 'id')->all())->placeholder('All Qbanks'),
                    Forms\Components\TextInput::make('subject')->label('Subject for every image (optional)')->maxLength(100)
                        ->helperText('Leave empty to take the subject of each image from the file (its heading or subject field).'),
                    Forms\Components\Toggle::make('download')->label('Download pictures the file links to on the web')->default(true)
                        ->helperText('Pictures written into the file are always saved. Downloading many web pictures takes a while; it carries on in the background.'),
                    ...AtlasImageResource::copyrightFields(),
                    Forms\Components\Toggle::make('confirm')->label('I confirm we may use these images under the licence chosen above')->default(false)->live()
                        ->helperText('Needed before any image can be published. A licence written in the file for an image is used for that image.'),
                    Forms\Components\Toggle::make('publish')->label('Publish them straight away')->default(false)->visible(fn (Forms\Get $get): bool => (bool) $get('confirm')),
                    Forms\Components\Placeholder::make('how')->label('How the file is read')->content(new HtmlString(
                        '<p>Each picture becomes one atlas image with its title, diagnosis, subject, description, credit and source, read from the picture data in the page '
                        .'(for example <code>const IMAGES = [{ title, src, … }]</code>), from <code>&lt;figure&gt;</code> elements with a caption, or from <code>&lt;img&gt;</code> tags. '
                        .'Pictures may be written into the file or be web addresses. Uploading the same file again updates the same images. '
                        .'Up to 512 MB per file and 10 files at a time; split a larger atlas into parts. You get a notification when it is done.</p>'
                    )),
                ])
                ->action(function (array $data): void {
                    $import = ContentImportUpload::record(ContentImport::ATLAS, $data, ['qbank_id', 'subject', 'download', 'source_name', 'source_url', 'license', 'attribution', 'confirm', 'publish']);
                    ImportAtlasHtml::dispatch($import->id)->afterCommit();
                    Notification::make()->success()->title('File queued')->body('The pictures are read in the background. You will get a notification when they are saved.')->send();
                }),
        ];
    }
}
