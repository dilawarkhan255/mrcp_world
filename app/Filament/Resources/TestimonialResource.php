<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages\ManageTestimonials;
use App\Filament\Support\CrudActions;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Real student reviews for the home page (audit 2026-12-31). Hidden there while none is published. */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Student reviews';

    protected static ?string $modelLabel = 'student review';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('rule')->hiddenLabel()->columnSpanFull()
                ->content('Only real reviews, in the student\'s own words and with their permission. Never write sample or invented reviews.'),
            Forms\Components\TextInput::make('name')->label('Name as shown')->required()->maxLength(120)->placeholder('e.g. Dr. A. K.'),
            Forms\Components\TextInput::make('detail')->label('Detail (optional)')->maxLength(160)->placeholder('e.g. MRCP Part 1, passed 2026'),
            Forms\Components\Textarea::make('quote')->label('Review')->required()->rows(4)->maxLength(600)->columnSpanFull(),
            Forms\Components\TextInput::make('sort_order')->label('Order')->numeric()->minValue(0)->default(0),
            Forms\Components\Toggle::make('is_published')->label('Show on the home page')->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->weight('bold')->searchable(),
            Tables\Columns\TextColumn::make('quote')->label('Review')->limit(90)->wrap(),
            Tables\Columns\TextColumn::make('detail')->placeholder('—')->toggleable(),
            Tables\Columns\TextColumn::make('sort_order')->label('Order')->sortable(),
            Tables\Columns\IconColumn::make('is_published')->label('Shown')->boolean(),
        ])->actions([
            CrudActions::view(),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])->bulkActions([CrudActions::bulkDelete(self::deletable())])->defaultSort('sort_order');
    }

    /** @return \Closure(Model): bool A review is never used elsewhere. */
    public static function deletable(): \Closure
    {
        return fn (Model $record): bool => true;
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ManageTestimonials::route('/')];
    }
}
