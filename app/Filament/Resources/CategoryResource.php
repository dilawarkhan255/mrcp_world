<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Filament\Support\CrudActions;
use App\Models\Category;
use App\Support\SubjectNames;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'slug'];
    }

    protected static int $globalSearchResultsLimit = 5;

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Category $record */
        return (string) ($record->name);
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Category $record */
        return ['Exam' => $record->exam->name ?? '—'];
    }

    /** @return Builder<Category> */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['exam:id,name']);
    }

    /** These resources have no edit page of their own: open the list, searched for the record. */
    public static function getGlobalSearchResultUrl(Model $record): string
    {
        /** @var Category $record */
        return static::getUrl('index', ['tableSearch' => $record->name]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('exam_id')->relationship('exam', 'name', modifyQueryUsing: fn (Builder $query) => $query->whereNull('content_exam_id'))->required()->searchable()->preload()->live(),
            Forms\Components\TextInput::make('name')->required()->maxLength(255)
                // A past paper is a mix of subjects: its MCQs go in Past papers and in their own subjects.
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && SubjectNames::looksLikePaper($value)) {
                        $fail('This looks like a past paper, not a subject. Add it under Past papers; its MCQs get their subjects when uploaded.');
                    }
                }),
            Forms\Components\TextInput::make('slug')->required()->maxLength(255)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('exam_id', $get('exam_id'))),
            Forms\Components\TextInput::make('sort_order')->label('Order')->numeric()->integer()->minValue(0)->maxValue(100000)->default(0)
                ->helperText('Students see subjects from the lowest number up; subjects with the same number are alphabetical.'),
            Forms\Components\Toggle::make('is_hidden')->label('Hidden from students and visitors')->default(false)
                ->helperText('For test subjects and the upload bin: their MCQs are left out of every student page and public count, even when published.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('exam.name')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('slug')->searchable(),
            Tables\Columns\TextColumn::make('sort_order')->label('Order')->sortable()->alignCenter(),
            Tables\Columns\IconColumn::make('is_hidden')->label('Hidden')->boolean()->trueIcon('heroicon-o-eye-slash')->falseIcon('heroicon-o-minus')->trueColor('warning')->falseColor('gray'),
        ])->filters([
            Tables\Filters\SelectFilter::make('exam')->relationship('exam', 'name'),
        ])->actions([
            CrudActions::view(),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make()->visible(self::deletable()),
            CrudActions::deleteWithContents(self::deletable(), 'name'),
        ])->bulkActions([CrudActions::bulkDelete(self::deletable()), CrudActions::bulkDeleteWithContents()])
            ->defaultSort(fn (Builder $query) => $query->orderBy('exam_id')->orderBy('sort_order')->orderBy('name'));
    }

    /** @return \Closure(Model): bool A subject that still has MCQs stays. */
    public static function deletable(): \Closure
    {
        return fn (Model $record): bool => ! DB::table('questions')->where('category_id', $record->getKey())->exists();
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategories::route('/')];
    }
}
