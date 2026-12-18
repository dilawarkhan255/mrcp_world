<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProtectionEventResource\Pages\ListProtectionEvents;
use App\Models\ProtectionEvent;
use App\Models\User;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only log of suspicious actions on protected pages (Print Screen, screenshot
 * shortcuts, developer tools, repeated focus loss), so admins can see which accounts
 * may be sharing content. Staff who may manage user accounts.
 */
class ProtectionEventResource extends Resource
{
    protected static ?string $model = ProtectionEvent::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'Users and billing';

    protected static ?string $navigationLabel = 'Content protection log';

    protected static ?string $modelLabel = 'protection event';

    protected static ?int $navigationSort = 95;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', User::class) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name,email'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('user.email')->label('Student')->searchable()
                    ->description(fn (ProtectionEvent $record): string => 'ID '.$record->user_id),
                Tables\Columns\TextColumn::make('type')->badge()
                    ->formatStateUsing(fn (string $state): string => ProtectionEvent::TYPES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'printscreen', 'capture_shortcut', 'scraping' => 'danger', 'devtools' => 'warning', default => 'gray'
                    }),
                Tables\Columns\TextColumn::make('page')->limit(60)->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(ProtectionEvent::TYPES),
            ])
            ->actions([])->bulkActions([])->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100]);
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ListProtectionEvents::route('/')];
    }
}
