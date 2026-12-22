<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Filament\Resources\UserResource\Pages\ViewUser;
use App\Filament\Support\CrudActions;
use App\Models\DeviceLogin;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DeviceGuard;
use App\Services\SubscriptionService;
use App\Support\Impersonation;
use App\Support\RoleGuard;
use App\Support\VisitorCountry;
use Closure;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;

/**
 * User accounts: add users, reset passwords and give roles (spatie). Admins
 * see full email addresses; a panel user without billing.users.manage sees
 * them masked, as the privacy notice promises.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Users and billing';

    protected static ?string $navigationLabel = 'Users';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Save the account fields. email_verified_at is not mass assignable on the
     * model (a student must never set it), so it is written explicitly here.
     *
     * @param  array<string, mixed>  $data
     */
    public static function saveAccount(User $user, array $data): User
    {
        $verified = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);
        $user->fill($data);
        $user->forceFill(['email_verified_at' => $verified]);
        $user->save();

        return $user;
    }

    /** Keeps the domain and hides the local part. */
    public static function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return substr($local, 0, 2).'***@'.$domain;
    }

    public static function showsFullEmail(): bool
    {
        return ! config('privacy.mask_email_for_editors') || (auth()->user()?->can('billing.users.manage') ?? false);
    }

    private static function canManageRoles(): bool
    {
        return auth()->user()?->can('system.roles.manage') ?? false;
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email'];
    }

    protected static int $globalSearchResultsLimit = 5;

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var User $record */
        return (string) ($record->name);
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var User $record */
        return ['Email' => self::showsFullEmail() ? $record->email : self::mask($record->email)];
    }

    /** @return Builder<User> */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with([]);
    }

    /** These resources have no edit page of their own: open the list, searched for the record. */
    public static function getGlobalSearchResultUrl(Model $record): string
    {
        /** @var User $record */
        return static::getUrl('index', ['tableSearch' => $record->email]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Account')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(255),
                Forms\Components\TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('password')->password()->revealable()
                    ->rule(Password::defaults())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'create' ? 'Share it with the user privately; they can change it in their settings.' : 'Leave empty to keep the current password.'),
                Forms\Components\Toggle::make('email_verified_at')->label('Email address verified')
                    ->formatStateUsing(fn ($state): bool => filled($state))
                    ->dehydrateStateUsing(fn ($state, ?User $record) => $state ? ($record->email_verified_at ?? now()) : null)
                    ->default(true)->inline(false)
                    ->helperText('Unverified users must confirm their email before they can practise.'),
            ]),
            Forms\Components\Section::make('Roles')->visible(fn (): bool => self::canManageRoles())->schema([
                Forms\Components\CheckboxList::make('roles')->label('')
                    ->relationship('roles', 'name', fn (Builder $query) => $query->where('guard_name', 'web')->orderBy('id'))
                    ->columns(3)->required()
                    ->helperText('admin: everything · editor: content · student: the student app. New roles appear here after you create them in Roles & permissions.')
                    ->rules([fn (?User $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                        $reason = RoleGuard::refusal($record, (array) $value, auth()->user());
                        if ($reason !== null) {
                            $fail($reason);
                        }
                    }]),
            ]),
            Forms\Components\Section::make('Extra permissions')->collapsed()->visible(fn (): bool => self::canManageRoles())
                ->description('Only for exceptions. Prefer giving a role; these add to the permissions of the user\'s roles.')
                ->schema([
                    Forms\Components\CheckboxList::make('permissions')->label('')
                        ->relationship('permissions', 'name', fn (Builder $query) => $query->where('guard_name', 'web')->orderBy('name'))
                        ->getOptionLabelFromRecordUsing(fn (Permission $record): string => RoleResource::label($record->name))
                        ->columns(2)->searchable()->bulkToggleable(),
                ]),
            Forms\Components\Section::make('Leaderboard')->collapsed()->columns(2)->schema([
                Forms\Components\Toggle::make('leaderboard_opt_in')->label('Shown on the leaderboard')->inline(false),
                Forms\Components\TextInput::make('leaderboard_name')->label('Display name')->maxLength(30)->regex('/^[\pL\pN][\pL\pN .\-_]*$/u')->notRegex('/@/'),
            ]),
        ]);
    }

    /** The user's own page (View). */
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Account')->icon('heroicon-o-user')->columns(4)->schema([
                Infolists\Components\TextEntry::make('name')->weight('bold'),
                Infolists\Components\TextEntry::make('email')->copyable(fn (): bool => self::showsFullEmail())
                    ->formatStateUsing(fn (string $state): string => self::showsFullEmail() ? $state : self::mask($state)),
                Infolists\Components\IconEntry::make('verified')->label('Email verified')->boolean()
                    ->state(fn (User $record): bool => $record->email_verified_at !== null),
                Infolists\Components\TextEntry::make('created_at')->label('Registered')->dateTime('j M Y, H:i'),
                Infolists\Components\TextEntry::make('roles.name')->label('Roles')->badge()->placeholder('No role'),
                Infolists\Components\TextEntry::make('leaderboard')->label('Leaderboard')
                    ->state(fn (User $record): string => $record->leaderboard_opt_in ? 'Shown as '.($record->leaderboard_name ?: $record->name) : 'Not shown'),
            ]),
            Infolists\Components\Section::make('Subscriptions')->icon('heroicon-o-credit-card')->schema([
                Infolists\Components\RepeatableEntry::make('subscriptions')->hiddenLabel()->columns(5)
                    ->state(fn (User $record) => $record->subscriptions()->with(['qbank:id,name', 'plan:id,name'])->latest('id')->limit(20)->get())
                    ->schema([
                        Infolists\Components\TextEntry::make('qbank.name')->label('Qbank')->weight('bold'),
                        Infolists\Components\TextEntry::make('plan.name')->label('Plan')->placeholder('—'),
                        Infolists\Components\TextEntry::make('state')->label('Status')->badge()
                            ->state(fn (Subscription $record): string => $record->stateLabel())
                            ->color(fn (Subscription $record): string => $record->isCurrent() ? 'success' : 'gray'),
                        Infolists\Components\TextEntry::make('ends_at')->label('Ends')->date('j M Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make('amount')->label('Paid')->placeholder('—')
                            ->formatStateUsing(fn ($state, Subscription $record): string => strtoupper((string) ($record->currency ?: 'GBP')).' '.number_format((float) $state, 2)),
                    ])->placeholder('No subscriptions.'),
            ]),
            // One account, one person (App\Services\DeviceGuard).
            Infolists\Components\Section::make('Devices and sign-ins')->icon('heroicon-o-device-phone-mobile')->schema([
                Infolists\Components\TextEntry::make('suspicious_reason')->label('Possibly shared')->color('warning')
                    ->visible(fn (User $record): bool => $record->suspicious_at !== null)
                    ->formatStateUsing(fn (User $record): string => $record->suspicious_reason.' (flagged '.$record->suspicious_at?->format('j M Y, H:i').')'),
                Infolists\Components\RepeatableEntry::make('devices')->hiddenLabel()->columns(4)
                    ->state(fn (User $record) => $record->devices()->orderByRaw('removed_at IS NULL DESC')->latest('last_seen_at')->limit(10)->get())
                    ->schema([
                        Infolists\Components\TextEntry::make('name')->label('Device')->weight('bold'),
                        Infolists\Components\TextEntry::make('country')->label('Country')
                            ->formatStateUsing(fn (?string $state): string => VisitorCountry::name($state))->placeholder('Unknown'),
                        Infolists\Components\TextEntry::make('last_seen_at')->label('Last used')->since()->placeholder('—'),
                        Infolists\Components\TextEntry::make('state')->label('Status')->badge()
                            ->state(fn (UserDevice $record): string => $record->removed_at === null ? 'In use' : 'Removed by '.$record->removed_by)
                            ->color(fn (UserDevice $record): string => $record->removed_at === null ? 'success' : 'gray'),
                    ])->placeholder('No devices yet.'),
                Infolists\Components\TextEntry::make('sign_ins')->label('Sign-ins in the last 30 days')
                    ->state(function (User $record): string {
                        $rows = DeviceLogin::where('user_id', $record->id)->where('created_at', '>=', now()->subDays(30))->get(['country', 'blocked']);
                        $countries = $rows->pluck('country')->filter()->unique()->map(fn (string $code): string => VisitorCountry::name($code))->join(', ');

                        return $rows->where('blocked', false)->count().' signed in, '.$rows->where('blocked', true)->count().' blocked'.($countries !== '' ? ' · '.$countries : '');
                    }),
            ]),
            Infolists\Components\Section::make('Practice')->icon('heroicon-o-chart-bar')->columns(4)->schema([
                Infolists\Components\TextEntry::make('sessions_total')->label('Sessions')
                    ->state(fn (User $record): int => (int) self::activity($record)?->sessions),
                Infolists\Components\TextEntry::make('answered_total')->label('MCQs answered')
                    ->state(fn (User $record): int => (int) self::activity($record)?->answered),
                Infolists\Components\TextEntry::make('correct_rate')->label('Correct')
                    ->state(function (User $record): string {
                        $activity = self::activity($record);

                        return $activity !== null && $activity->answered > 0 ? round($activity->correct / $activity->answered * 100).'%' : '—';
                    }),
                Infolists\Components\TextEntry::make('last_active')->label('Last practice')
                    ->state(fn (User $record): ?string => self::activity($record)?->last_at)->since()->placeholder('Never'),
            ]),
        ]);
    }

    /** One user's practice totals, read once per page. */
    private static function activity(User $record): ?object
    {
        return once(fn (): ?object => DB::table('practice_sessions')->where('user_id', $record->id)
            ->selectRaw('count(*) as sessions, coalesce(sum(answered_count), 0) as answered, coalesce(sum(correct_count), 0) as correct, max(updated_at) as last_at')
            ->first());
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('bold')
                ->description(fn (User $record): string => self::showsFullEmail() ? $record->email : self::mask($record->email)),
            Tables\Columns\TextColumn::make('email')->searchable()->hidden(),
            Tables\Columns\TextColumn::make('roles.name')->label('Roles')->badge()
                ->color(fn (string $state): string => match ($state) {
                    'admin' => 'danger', 'editor' => 'warning', 'student' => 'gray', default => 'primary'
                }),
            Tables\Columns\IconColumn::make('email_verified_at')->label('Verified')->boolean()
                ->state(fn (User $record): bool => $record->email_verified_at !== null),
            Tables\Columns\TextColumn::make('subscriptions_count')->label('Active Qbanks')
                ->state(fn (User $record): int => (int) ($record->getAttribute('active_subscriptions') ?? 0))->alignCenter(),
            // One account, one person (App\Services\DeviceGuard): an account that looks shared.
            Tables\Columns\IconColumn::make('suspicious_at')->label('Shared?')->alignCenter()
                ->state(fn (User $record): bool => $record->suspicious_at !== null)
                ->icon(fn (bool $state): ?string => $state ? 'heroicon-o-exclamation-triangle' : null)->color('warning')
                ->tooltip(fn (User $record): ?string => $record->suspicious_reason),
            Tables\Columns\TextColumn::make('created_at')->label('Registered')->since()->sortable(),
        ])->filters([
            Tables\Filters\Filter::make('suspicious')->label('Possibly shared')
                ->query(fn (Builder $query) => $query->whereNotNull('suspicious_at')),
            Tables\Filters\SelectFilter::make('roles')->relationship('roles', 'name')->multiple()->preload(),
            Tables\Filters\TernaryFilter::make('email_verified_at')->label('Email verified')->nullable(),
            Tables\Filters\Filter::make('subscribed')->label('Has an active subscription')
                ->query(fn (Builder $query) => $query->whereIn('id', Subscription::query()->current()->select('user_id'))),
        ])->actions([
            CrudActions::viewPage(self::class),
            Tables\Actions\EditAction::make()
                ->using(fn (User $record, array $data): User => self::saveAccount($record, $data)),
            // Opens the student app as this student, read-only (App\Support\Impersonation). Admin role only.
            Tables\Actions\Action::make('viewAsStudent')->iconButton()->label('View as student')->icon('heroicon-o-eye')->color('info')
                ->visible(fn (User $record): bool => Impersonation::allowed(auth()->user(), $record))
                ->requiresConfirmation()
                ->modalHeading(fn (User $record): string => 'View the app as '.$record->name.'?')
                ->modalDescription('You will see the student app exactly as this student does. Nothing can be changed in their name while you look, and the visit is logged. Use "Return to the admin panel" in the yellow bar to come back.')
                ->modalSubmitActionLabel('View as student')
                ->action(function (User $record) {
                    /** @var User $admin */
                    $admin = auth()->user();

                    return redirect(Impersonation::startUrl($admin, $record));
                }),
            self::grantAccessAction(),
            self::passwordResetAction(),
            self::resetDevicesAction(Tables\Actions\Action::class),
            self::clearFlagAction(Tables\Actions\Action::class),
            Tables\Actions\Action::make('removeFromLeaderboard')->iconButton()->label('Remove from leaderboard')->icon('heroicon-o-trophy')->color('gray')
                ->visible(fn (User $record): bool => $record->leaderboard_opt_in)
                ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                ->requiresConfirmation()
                ->modalDescription('The student disappears from the leaderboard within ten minutes and can opt in again with another name.')
                ->action(function (User $record): void {
                    $record->update(['leaderboard_opt_in' => false, 'leaderboard_name' => null]);
                    Notification::make()->success()->title('Removed from the leaderboard')->send();
                }),
            Tables\Actions\DeleteAction::make()->visible(self::deletable()),
            CrudActions::deleteWithContents(self::deletable(), 'email', fn (Model $record): bool => $record->getKey() !== auth()->id()),
        ])->bulkActions([CrudActions::bulkDelete(self::deletable()), CrudActions::bulkDeleteWithContents(fn (Model $record): bool => $record->getKey() !== auth()->id())])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['roles:id,name', 'roles.permissions:id,name', 'permissions:id,name'])
                ->withCount(['subscriptions as active_subscriptions' => fn (Builder $query) => $query->whereIn('id', Subscription::query()->current()->select('id'))]))
            ->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100]);
    }

    /**
     * Open or extend a student's access to a Qbank from their row: a subscription row made from the
     * plan (reference "Granted by admin"), activated at once. A running subscription is extended, not cut short.
     */
    public static function grantAccessAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('grantAccess')->iconButton()->label('Give or extend access')->icon('heroicon-o-key')->color('success')
            ->visible(fn (User $record): bool => self::isStudentAccount($record))
            ->authorize(fn (): bool => auth()->user()?->can('create', Subscription::class) ?? false)
            ->modalHeading(fn (User $record): string => 'Give '.$record->name.' access')
            ->modalDescription('Starts now, or after the end of a subscription to the same Qbank that is still running. The student gets a notification.')
            ->modalSubmitActionLabel('Open access')
            ->form([
                Forms\Components\Select::make('qbank_id')->label('Qbank')->required()->live()
                    ->options(fn (): array => Qbank::orderBy('sort_order')->pluck('name', 'id')->all()),
                Forms\Components\Select::make('plan_id')->label('Plan')->required()->live()
                    ->options(fn (Forms\Get $get): array => Plan::where('qbank_id', $get('qbank_id'))->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (Plan $plan): array => [$plan->id => $plan->name.' ('.$plan->duration_days.' days)'])->all())
                    ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('days', Plan::find($state)?->duration_days)),
                Forms\Components\TextInput::make('days')->label('Days of access')->numeric()->minValue(1)->maxValue(3650)->required(),
                Forms\Components\TextInput::make('note')->label('Note (optional)')->maxLength(1000)->helperText('For example: paid by bank transfer, ref. 1234.'),
            ])
            ->action(function (User $record, array $data): void {
                $plan = Plan::where('qbank_id', $data['qbank_id'])->findOrFail($data['plan_id']);
                $subscription = Subscription::create([
                    'user_id' => $record->id, 'qbank_id' => $plan->qbank_id, 'plan_id' => $plan->id,
                    'status' => Subscription::STATUS_PENDING, 'amount' => $plan->price, 'currency' => $plan->currency ?? 'GBP',
                    'payment_reference' => 'Granted by admin', 'admin_note' => $data['note'] ?? null,
                ]);
                /** @var User $admin */
                $admin = auth()->user();
                $active = app(SubscriptionService::class)->activate($subscription, $admin, (int) $data['days']);
                Notification::make()->success()->title('Access open until '.$active->ends_at?->toFormattedDateString())->send();
            });
    }

    /**
     * Sign the account out of every device, so the student can start again on the ones they use
     * (for example after getting a new phone). It does not count as one of the student's changes.
     *
     * @param  class-string<Tables\Actions\Action>|class-string<Action>  $class
     */
    public static function resetDevicesAction(string $class): Tables\Actions\Action|Action
    {
        $action = $class::make('resetDevices')->label('Reset devices')->icon('heroicon-o-device-phone-mobile')->color('gray')
            ->visible(fn (User $record): bool => self::isStudentAccount($record))
            ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->requiresConfirmation()
            ->modalHeading('Reset this account\'s devices?')
            ->modalDescription('Every device is removed and signed out on its next page. The next devices the student logs in on are added again, up to the limit.')
            ->modalSubmitActionLabel('Reset devices')
            ->action(function (User $record): void {
                $count = app(DeviceGuard::class)->resetByAdmin($record);
                Notification::make()->success()->title($count.' device'.($count === 1 ? '' : 's').' removed')->send();
            });

        return $action instanceof Tables\Actions\Action ? $action->iconButton() : $action;
    }

    /**
     * Clear the "possibly shared" flag after looking into it.
     *
     * @param  class-string<Tables\Actions\Action>|class-string<Action>  $class
     */
    public static function clearFlagAction(string $class): Tables\Actions\Action|Action
    {
        $action = $class::make('clearSharedFlag')->label('Clear "possibly shared"')->icon('heroicon-o-check-badge')->color('warning')
            ->visible(fn (User $record): bool => $record->suspicious_at !== null)
            ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'Reason: '.$record->suspicious_reason.' Clear the flag once you have looked into it; it comes back if it happens again.')
            ->action(function (User $record): void {
                $record->forceFill(['suspicious_at' => null, 'suspicious_reason' => null])->save();
                Notification::make()->success()->title('Flag cleared')->send();
            });

        return $action instanceof Tables\Actions\Action ? $action->iconButton() : $action;
    }

    /** A student (or roleless) account, read from the roles the list already loads: no query per row. */
    private static function isStudentAccount(User $record): bool
    {
        return $record->roles->pluck('name')->every(fn (mixed $name): bool => $name === 'student');
    }

    /** Email the student the normal "reset your password" link. The admin never sees or sets the password. */
    public static function passwordResetAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('sendPasswordReset')->iconButton()->label('Send password reset link')->icon('heroicon-o-envelope')->color('gray')
            ->visible(fn (User $record): bool => self::isStudentAccount($record))
            ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->requiresConfirmation()
            ->modalHeading('Send a password reset link?')
            ->modalDescription(fn (User $record): string => 'An email with a link to choose a new password goes to '.(self::showsFullEmail() ? $record->email : self::mask($record->email)).'. The link works for 60 minutes.')
            ->modalSubmitActionLabel('Send link')
            ->action(function (User $record): void {
                $status = PasswordBroker::sendResetLink(['email' => $record->email]);
                $status === PasswordBroker::RESET_LINK_SENT
                    ? Notification::make()->success()->title('Reset link sent')->send()
                    : Notification::make()->warning()->title('Not sent')->body(__($status))->send();
            });
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/'), 'view' => ViewUser::route('/{record}')];
    }

    /** @return Closure(Model): bool Never your own account, nor one that uploaded MCQ imports (kept for the record). */
    public static function deletable(): Closure
    {
        return fn (Model $record): bool => $record->getKey() !== auth()->id()
            && ! DB::table('question_imports')->where('user_id', $record->getKey())->exists();
    }
}
