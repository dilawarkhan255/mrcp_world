<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuestionImportResource\Pages\ManageQuestionImports;
use App\Filament\Support\CrudActions;
use App\Jobs\ImportQuestions;
use App\Jobs\ImportQuestionsFromPdf;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\QuestionImport;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class QuestionImportResource extends Resource
{
    protected static ?string $model = QuestionImport::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationLabel = 'Bulk MCQ uploads';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('exam_id')->relationship('exam', 'name', modifyQueryUsing: fn (Builder $query) => $query->whereNull('content_exam_id'))->required()->live(),
            Forms\Components\Select::make('past_paper_id')->relationship('pastPaper', 'title', modifyQueryUsing: fn (Builder $query, Get $get) => $query->where('exam_id', $get('exam_id')))->searchable()->optionsLimit(50)
                ->rules(fn (Get $get): array => [Rule::exists('past_papers', 'id')->where('exam_id', $get('exam_id'))]),
            Forms\Components\FileUpload::make('path')->label('CSV or XLSX file (first sheet only)')->disk('local')->directory('question-imports')->visibility('private')->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->maxSize(20480)->rules(['extensions:csv,xlsx'])->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.'.strtolower($file->getClientOriginalExtension()))->required(),
            Forms\Components\Toggle::make('publish')->label('Publish imported questions')->default(false),
            Forms\Components\Toggle::make('check_only')->label('Check the file first (nothing is saved)')->default(true)
                ->helperText('Reads every row and lists the errors, duplicate codes, and how many MCQs would be new or updated. Then use "Import this file" on the report row.'),
            Forms\Components\Placeholder::make('instructions')->content('Use the downloadable template. Category slugs must exist in this exam. Matching question codes are updated, including archived questions. Files are private; processing runs in the background. Maximum 20 MB / 50,000 rows per file; split larger datasets into files.'),
        ]);
    }

    /**
     * "Upload PDF / HTML": on the Bulk MCQ uploads page and on the MCQs page.
     * The file is read in the queue by ImportQuestionsFromPdf.
     */
    public static function uploadFileAction(): Actions\Action
    {
        return Actions\Action::make('uploadPdf')->label('Upload PDF / HTML')->icon('heroicon-o-document-text')->color('primary')
            ->modalHeading('Create MCQs from a PDF or HTML quiz file')->modalSubmitActionLabel('Upload')
            ->form(self::pdfForm())
            ->authorize(fn (): bool => (bool) auth()->user()?->can('create', QuestionImport::class))
            ->action(function (array $data) {
                $import = QuestionImport::create([
                    'user_id' => auth()->id(), 'exam_id' => $data['exam_id'], 'past_paper_id' => $data['past_paper_id'] ?? null, 'category_id' => $data['category_id'] ?? null,
                    'path' => $data['path'], 'source' => 'pdf', 'publish' => (bool) ($data['publish'] ?? false), 'last_row' => 0,
                ]);
                ImportQuestionsFromPdf::dispatch($import->id)->afterCommit();
                Notification::make()->title('File queued')->body('The file is read in the background. Progress appears in Bulk MCQ uploads.')->success()->send();
            });
    }

    /** @return array<Forms\Components\Component> */
    public static function pdfForm(): array
    {
        return [
            Forms\Components\Select::make('exam_id')->label('Exam')->options(fn (): array => Exam::query()->whereNull('content_exam_id')->orderBy('sort_order')->pluck('name', 'id')->all())->required()->live(),
            Forms\Components\Select::make('past_paper_id')->label('Past paper (leave empty for the main MCQ bank)')
                ->options(fn (Get $get): array => PastPaper::query()->where('exam_id', $get('exam_id'))->orderByDesc('year')->pluck('title', 'id')->all())
                ->searchable()->rules(fn (Get $get): array => [Rule::exists('past_papers', 'id')->where('exam_id', $get('exam_id'))]),
            Forms\Components\Select::make('category_id')->label('Subject (for MCQs without a "Subject:" line)')
                ->options(fn (Get $get): array => Category::query()->where('exam_id', $get('exam_id'))->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()->helperText('Only for a file of one subject, e.g. Cardiology. Leave it empty for a past paper: each MCQ then gets its subject from its own words.')
                ->rules(fn (Get $get): array => [Rule::exists('categories', 'id')->where('exam_id', $get('exam_id'))]),
            Forms\Components\FileUpload::make('path')->label('PDF or HTML quiz file of MCQs')->disk('local')->directory('question-imports')->visibility('private')
                ->acceptedFileTypes(['application/pdf', 'text/html', 'application/xhtml+xml', 'text/plain'])->maxSize(20480)->rules(['extensions:pdf,html,htm'])
                ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.'.(in_array(strtolower($file->getClientOriginalExtension()), ['html', 'htm'], true) ? 'html' : 'pdf'))->required(),
            Forms\Components\Toggle::make('publish')->label('Publish the MCQs straight away')->default(false)
                ->helperText('On: students see them at once (a chosen past paper is published too). Off: they are saved as drafts to check first; admins see them either way.'),
            Forms\Components\Placeholder::make('html')->label('HTML quiz file')->content(new HtmlString(
                '<p>An interactive quiz page (for example "MRCP Part 1 – Rheumatology (22 MCQs)") is read from its question data, without running it: '
                .'question text, investigations table, options, answer, explanation, "why the other options are wrong", mnemonic, guideline references, YouTube search topic and specialty (matched to a subject of this exam). '
                .'Each MCQ keeps the id from the page (e.g. s1-174), so uploading an edited file again updates the same MCQs.</p>'
            )),
            Forms\Components\Placeholder::make('how')->label('PDF format')->content(new HtmlString(
                '<p>The PDF is read as text (no AI). Write each MCQ like this:</p>'
                .'<pre style="margin:.5rem 0;padding:.75rem;border-radius:.5rem;background:rgba(148,163,184,.12);white-space:pre-wrap;font-size:.8rem">'
                .'1. A 30-year-old woman has tremor, weight loss and a goitre with a bruit. What is the most likely diagnosis?
A. Toxic multinodular goitre
B. Graves disease
C. Hashimoto thyroiditis
D. De Quervain thyroiditis
E. Thyroid lymphoma
Answer: B
Explanation: Graves disease is the commonest cause of hyperthyroidism in young women… (optional)
Subject: Endocrinology (optional)'
                .'</pre>'
                .'<p>Questions can be numbered 1. / 1) / Q1. Options A–E as A. or A). Answers can also be in an answer key at the end: a line "Answers" then "1. B", "2. C"… The subject must match a subject of this exam; an MCQ without one gets the subject its words point to, learnt from the MCQs of this exam, or "Unsorted (PDF import)" when no subject is clearly ahead. Uploading the same PDF again updates those MCQs instead of duplicating them. Scanned PDFs (pictures of pages) cannot be read. Up to 20 MB.</p>'
            )),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('id')->label('Upload'),
            Tables\Columns\TextColumn::make('source')->label('Type')->badge()
                ->formatStateUsing(fn (?string $state): string => $state === 'pdf' ? 'PDF / HTML' : 'CSV / XLSX')
                ->color(fn (?string $state): string => $state === 'pdf' ? 'info' : 'gray'),
            Tables\Columns\TextColumn::make('exam.name'),
            Tables\Columns\TextColumn::make('pastPaper.title')->label('Past paper')->placeholder('Main bank'),
            Tables\Columns\TextColumn::make('status')->badge(),
            Tables\Columns\TextColumn::make('processed'),
            Tables\Columns\TextColumn::make('imported')->label('Accepted rows')
                ->tooltip('Rows read when the file was uploaded. MCQs archived or deleted later still count here; the MCQs list shows what is live now.'),
            Tables\Columns\TextColumn::make('rejected'),
            Tables\Columns\TextColumn::make('updates')->label('Updates')->toggleable()
                ->tooltip('Valid rows whose code already exists: they update that MCQ instead of adding one.'),
            Tables\Columns\TextColumn::make('created_at')->dateTime(),
        ])->actions([
            // The report is the view of an upload. Admins may delete an upload record (its MCQs stay).
            Tables\Actions\Action::make('report')->label('View report')->iconButton()->icon('heroicon-o-eye')->color('gray')->modalHeading('Import report')->modalSubmitAction(false)->modalCancelActionLabel('Close')
                ->modalContent(fn (QuestionImport $record) => view('imports.report', ['record' => $record])),
            // After "Check the file first": import the same file for real.
            Tables\Actions\Action::make('importChecked')->label('Import this file')->icon('heroicon-o-arrow-down-tray')->color('success')
                ->visible(fn (QuestionImport $record): bool => $record->status === 'checked')
                ->authorize(fn (): bool => auth()->user()?->can('create', Question::class) ?? false)
                ->requiresConfirmation()
                ->modalDescription(fn (QuestionImport $record): string => number_format($record->imported).' valid rows will be saved ('.number_format($record->imported - $record->updates).' new, '.number_format($record->updates).' updates). Rows with errors are skipped.')
                ->action(function (QuestionImport $record): void {
                    $record->update(['check_only' => false, 'status' => 'pending', 'processed' => 0, 'imported' => 0, 'rejected' => 0, 'updates' => 0, 'last_row' => 0, 'errors' => null, 'failure' => null]);
                    ImportQuestions::dispatch($record->id)->afterCommit();
                    Notification::make()->success()->title('Import queued')->send();
                }),
            Tables\Actions\DeleteAction::make()->modalDescription('Deletes this upload record and its private file. The MCQs it created stay.'),
        ])->bulkActions([CrudActions::bulkDelete()])->poll('10s')->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100]);
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ManageQuestionImports::route('/')];
    }
}
