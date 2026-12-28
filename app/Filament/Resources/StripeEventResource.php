<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StripeEventResource\Pages\ListStripeEvents;
use App\Filament\Support\CrudActions;
use App\Models\StripeEvent;
use App\Models\Subscription;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Log of the Stripe webhook events (StripeWebhookController): what arrived,
 * and whether it was processed, ignored, rejected or failed. Staff who may see subscriptions;
 * admins may delete rows.
 */
class StripeEventResource extends Resource
{
    protected static ?string $model = StripeEvent::class;

    protected static ?string $navigationIcon = 'heroicon-o-signal';

    protected static ?string $navigationGroup = 'Sales and payments';

    protected static ?string $navigationLabel = 'Stripe webhook log';

    protected static ?string $modelLabel = 'Stripe event';

    protected static ?int $navigationSort = 90;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', Subscription::class) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /** Admins only (StripeEventPolicy): a row is a log line, deleting it changes no payment. */
    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('deleteAny', StripeEvent::class) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $problems = StripeEvent::where('status', StripeEvent::STATUS_FAILED)->where('created_at', '>=', now()->subDays(7))->count()
            + StripeEvent::where('status', StripeEvent::STATUS_REJECTED)->where('updated_at', '>=', now()->subDay())->count();

        return $problems > 0 ? (string) $problems : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('updated_at')->label('Received')->dateTime('j M Y, H:i')->sortable(),
            Tables\Columns\TextColumn::make('type')->searchable()->weight('bold')
                ->description(fn (StripeEvent $record): ?string => $record->type === StripeEvent::TEST_TYPE ? 'Test from the admin panel' : null),
            Tables\Columns\TextColumn::make('status')->badge()
                ->color(fn (string $state): string => match ($state) {
                    StripeEvent::STATUS_PROCESSED => 'success', StripeEvent::STATUS_FAILED, StripeEvent::STATUS_REJECTED => 'danger', default => 'gray'
                }),
            // The event id sits under its Stripe object, so the table fits without scrolling sideways.
            Tables\Columns\TextColumn::make('object_id')->label('Stripe object / event')->searchable(['object_id', 'event_id'])->copyable()->placeholder('—')->limit(30)
                ->description(fn (StripeEvent $record): string => Str::limit((string) $record->event_id, 30)),
            Tables\Columns\TextColumn::make('attempts')->label('Tries')->alignCenter(),
            Tables\Columns\TextColumn::make('message')->label('Error')->limit(80)->wrap()->placeholder('—'),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->options([
                StripeEvent::STATUS_PROCESSED => 'Processed', StripeEvent::STATUS_IGNORED => 'Ignored', StripeEvent::STATUS_FAILED => 'Failed', StripeEvent::STATUS_REJECTED => 'Rejected',
            ]),
        ])->actions([
            Tables\Actions\DeleteAction::make()->modalDescription('Removes this line from the log only. No payment, subscription or refund changes.'),
        ])->bulkActions([CrudActions::bulkDelete()])->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100]);
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ListStripeEvents::route('/')];
    }
}
