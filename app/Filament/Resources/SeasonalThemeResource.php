<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SeasonalThemeResource\Pages\ManageSeasonalThemes;
use App\Filament\Support\CrudActions;
use App\Models\SeasonalTheme;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The calendar of seasonal looks of the public pages (App\Support\SeasonalThemes):
 * Winter, Christmas and New Year repeat every year; Ramadan and Eid move, so each
 * year has its own line, to check after the moon sighting.
 */
class SeasonalThemeResource extends Resource
{
    protected static ?string $model = SeasonalTheme::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Seasonal themes';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->maxLength(120)->placeholder('Ramadan 2029'),
            Forms\Components\Select::make('theme')->options(SeasonalTheme::THEMES)->required()->native(false),
            Forms\Components\DatePicker::make('starts_on')->label('From')->required()->native(false),
            Forms\Components\DatePicker::make('ends_on')->label('To (included)')->required()->native(false)
                ->rule(fn (Forms\Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                    if (! $get('repeats_yearly') && $get('starts_on') && $value < $get('starts_on')) {
                        $fail('The end date must be on or after the start date.');
                    }
                }),
            Forms\Components\Toggle::make('repeats_yearly')->label('Every year on these days')
                ->helperText('On: only day and month count (Winter, Christmas, New Year; may run across New Year). Off: these exact dates (Ramadan, Eid).'),
            Forms\Components\Toggle::make('is_active')->label('On')->default(true),
            Forms\Components\TextInput::make('message')->label('Message on the strip')->maxLength(160)->columnSpanFull()
                ->helperText('Optional. Empty: the theme\'s own message, for example "Stay warm and keep revising for MRCP." No offers or prices here.'),
            Forms\Components\TextInput::make('notes')->maxLength(255)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->weight('bold')->searchable(),
            Tables\Columns\TextColumn::make('theme')->badge()->color('gray')
                ->formatStateUsing(fn (string $state): string => explode(' (', SeasonalTheme::THEMES[$state] ?? $state)[0]),
            Tables\Columns\TextColumn::make('starts_on')->label('From')
                ->formatStateUsing(fn (SeasonalTheme $record): string => $record->starts_on->format($record->repeats_yearly ? 'j M' : 'j M Y')),
            Tables\Columns\TextColumn::make('ends_on')->label('To')
                ->formatStateUsing(fn (SeasonalTheme $record): string => $record->ends_on->format($record->repeats_yearly ? 'j M' : 'j M Y')),
            Tables\Columns\IconColumn::make('repeats_yearly')->label('Yearly')->boolean(),
            Tables\Columns\IconColumn::make('is_active')->label('On')->boolean(),
            Tables\Columns\TextColumn::make('notes')->limit(50)->placeholder('—')->toggleable(),
        ])->actions([
            CrudActions::view(),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])->bulkActions([CrudActions::bulkDelete(self::deletable())])->defaultSort('starts_on');
    }

    /** @return \Closure(Model): bool Calendar lines are never in use elsewhere. */
    public static function deletable(): \Closure
    {
        return fn (Model $record): bool => true;
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ManageSeasonalThemes::route('/')];
    }
}
