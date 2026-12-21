<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HelpChatResource\Pages\ListHelpChats;
use App\Filament\Support\CrudActions;
use App\Models\HelpChat;
use App\Models\HelpChatMessage;
use Filament\Forms;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** Conversations of the visitor help chat on the public pages (App\Services\HelpChat): read only. */
class HelpChatResource extends Resource
{
    protected static ?string $model = HelpChat::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Help chats';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('created_at')->label('Started')->dateTime('j M Y, H:i')->sortable(),
            Tables\Columns\TextColumn::make('first_message')->label('First question')->limit(90)->wrap()->searchable(),
            Tables\Columns\TextColumn::make('messages_count')->label('Messages')->badge()->color('gray')->sortable(),
            Tables\Columns\TextColumn::make('page')->label('Page')->placeholder('—')->limit(40)->toggleable(),
            Tables\Columns\TextColumn::make('last_message_at')->label('Last message')->since()->sortable(),
        ])->actions([
            Tables\Actions\ViewAction::make()->modalHeading('Help chat')->modalWidth('2xl')->form([
                Forms\Components\Placeholder::make('started')
                    ->content(fn (HelpChat $record): string => ($record->created_at?->toDayDateTimeString() ?? '').($record->page ? ' · on '.$record->page : '')),
                Forms\Components\Placeholder::make('conversation')->label('')
                    ->content(fn (HelpChat $record): HtmlString => self::transcript($record)),
            ]),
            Tables\Actions\DeleteAction::make(),
        ])->bulkActions([CrudActions::bulkDelete()])->defaultSort('id', 'desc');
    }

    /** The conversation as speech bubbles (text escaped). */
    public static function transcript(HelpChat $chat): HtmlString
    {
        $html = $chat->messages->map(function (HelpChatMessage $message): string {
            $visitor = $message->role === 'user';
            $style = $visitor
                ? 'margin:0 0 .6rem auto;background:rgba(30,111,217,.09);color:#0f172a'
                : 'margin:0 auto .6rem 0;background:#f1f5f9;color:#0f172a';

            return '<div style="max-width:85%;padding:.6rem .8rem;border-radius:.75rem;white-space:pre-wrap;font-size:.875rem;line-height:1.5;'.$style.'">'
                .'<div style="font-size:.7rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#64748b;margin-bottom:.2rem">'
                .($visitor ? 'Visitor' : 'Assistant').' · '.e($message->created_at?->format('H:i') ?? '').'</div>'.e($message->content).'</div>';
        })->implode('');

        return new HtmlString('<div style="display:flex;flex-direction:column">'.$html.'</div>');
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ListHelpChats::route('/')];
    }
}
