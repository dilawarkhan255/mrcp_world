<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LabValueGroupResource\Pages\ManageLabValueGroups;
use App\Filament\Support\CrudActions;
use App\Models\LabValueGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The normal lab values students see on the Lab values page and in the pop-up on the MCQ
 * screens (App\Support\LabValues): one row per group, its tests edited inside the group.
 * A CSV upload (Group, Test, Range, Unit) adds or updates many at once.
 */
class LabValueGroupResource extends Resource
{
    protected static ?string $model = LabValueGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Lab values';

    protected static ?string $modelLabel = 'lab value group';

    protected static ?string $pluralModelLabel = 'Lab values';

    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('Group')->required()->maxLength(120)
                ->unique(ignoreRecord: true)->placeholder('Liver function'),
            Forms\Components\TextInput::make('sort_order')->label('Order')->numeric()->minValue(0)->default(0)
                ->helperText('Lower numbers come first.'),
            Forms\Components\Repeater::make('values')->label('Tests')->relationship()
                ->schema([
                    Forms\Components\TextInput::make('test')->required()->maxLength(160)->placeholder('Sodium'),
                    Forms\Components\TextInput::make('range')->label('Normal range')->required()->maxLength(80)->placeholder('137–144'),
                    Forms\Components\TextInput::make('unit')->maxLength(40)->placeholder('mmol/L'),
                ])
                ->columns(3)->orderColumn('sort_order')->reorderable()->defaultItems(1)
                ->addActionLabel('Add a test')->itemLabel(fn (array $state): ?string => $state['test'] ?? null)
                ->collapsible()->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('title')->label('Group')->weight('bold')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('values_count')->label('Tests')->counts('values')->badge()->color('gray'),
            Tables\Columns\TextColumn::make('sort_order')->label('Order')->sortable(),
            Tables\Columns\TextColumn::make('updated_at')->label('Last changed')->since()->sortable()->toggleable(),
        ])->actions([
            CrudActions::view(),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make()->modalDescription('The group and all its tests are removed from the students\' lab values.'),
        ])->bulkActions([CrudActions::bulkDelete(self::deletable())])->defaultSort('sort_order');
    }

    /** @return \Closure(Model): bool A group is only reference text: it is never in use elsewhere. */
    public static function deletable(): \Closure
    {
        return fn (Model $record): bool => true;
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ManageLabValueGroups::route('/')];
    }
}
