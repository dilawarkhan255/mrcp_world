<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Dashboard;
use App\Filament\Support\CrudModal;
use App\Filament\Support\FieldPlaceholder;
use App\Http\Middleware\EndImpersonationInAdmin;
use Filament\Actions;
use Filament\Forms;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Notifications\Livewire\Notifications;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Tables;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Table row actions are icon buttons with their name as a tooltip, the
     * same in every resource. Edit and delete keep Filament's pencil and bin
     * icons (set in their setUp(), which runs after these defaults); custom
     * actions name their own icons.
     */
    public function boot(): void
    {
        // Alerts in the bottom-right corner, so they never cover the top bars (owner's choice 2026-12-23).
        Notifications::alignment(Alignment::End);
        Notifications::verticalAlignment(VerticalAlignment::End);
        // Dates in tables and view pages in the signed-in staff member's own timezone (audit 2026-12-31).
        $zone = fn (): ?string => auth()->user()?->displayTimezone();
        Tables\Columns\TextColumn::configureUsing(fn (Tables\Columns\TextColumn $column) => $column->timezone($zone));
        TextEntry::configureUsing(fn (TextEntry $entry) => $entry->timezone($zone));
        Tables\Actions\EditAction::configureUsing(fn (Tables\Actions\EditAction $action) => CrudModal::style($action
            ->iconButton()->color('primary'), 'edit'));
        Tables\Actions\DeleteAction::configureUsing(fn (Tables\Actions\DeleteAction $action) => $action
            ->iconButton());
        // View: an eye icon in the logo's cyan, before Edit.
        Tables\Actions\ViewAction::configureUsing(fn (Tables\Actions\ViewAction $action) => CrudModal::style($action
            ->iconButton()->color('info'), 'view'));
        // Create, Edit and View windows: centred modals with one look (App\Filament\Support\CrudModal).
        Actions\CreateAction::configureUsing(fn (Actions\CreateAction $action) => CrudModal::style($action, 'create'));
        Actions\EditAction::configureUsing(fn (Actions\EditAction $action) => CrudModal::style($action, 'edit'));
        Actions\ViewAction::configureUsing(fn (Actions\ViewAction $action) => CrudModal::style($action, 'view'));
        Tables\Actions\CreateAction::configureUsing(fn (Tables\Actions\CreateAction $action) => CrudModal::style($action, 'create'));
        // Every form field gets a placeholder made from its label, unless it sets its own (FieldPlaceholder).
        // (Selects keep Filament's own "Select an option", which they set after this.)
        foreach ([Forms\Components\TextInput::class, Forms\Components\Textarea::class, Forms\Components\MarkdownEditor::class, Forms\Components\RichEditor::class] as $field) {
            $field::configureUsing(fn (Forms\Components\TextInput|Forms\Components\Textarea|Forms\Components\MarkdownEditor|Forms\Components\RichEditor $component) => $component
                ->placeholder(fn (Forms\Components\Field $component): string => FieldPlaceholder::for($component)));
        }
        Tables\Actions\Action::configureUsing(fn (Tables\Actions\Action $action) => $action
            ->tooltip(fn (): ?string => $action->isIconButton() ? $action->getLabel() : null));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // "Forgot password?" on the admin login: a reset link by email (Filament's own pages).
            ->passwordReset()
            // "Profile" in the user menu: change your name, email and password inside the panel.
            ->profile(EditProfile::class, isSimple: false)
            ->brandName(fn (): string => (string) config('app.name'))
            ->brandLogo(asset('brand/mrcp-world-logo.trim.png'))
            ->darkModeBrandLogo(asset('brand/mrcp-world-logo.dark.png'))
            ->brandLogoHeight('4rem')
            ->favicon(asset('brand/mrcp-world-mark.trim.png'))
            // The same face as the student app (Inter), served by Filament's font provider (Bunny Fonts).
            ->font('Inter')
            // Leaving a create or edit page with unsaved changes asks first (audit 2026-12-31).
            ->unsavedChangesAlerts()
            ->colors([
                'primary' => Color::hex('#0B2A6F'),
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->maxContentWidth(MaxWidth::Full)
            ->navigationGroups([
                // Daily work first; logs and system settings folded away (audit 2026-12-31).
                NavigationGroup::make('Content'),
                NavigationGroup::make('Community'),
                // Money in one place: Sales, Subscriptions, Plans.
                NavigationGroup::make('Sales and payments'),
                NavigationGroup::make('Users and billing'),
                NavigationGroup::make('Media'),
                // Stripe webhook log and content protection log.
                NavigationGroup::make('Logs')->collapsed(),
                NavigationGroup::make('System')->collapsed(),
            ])
            ->darkMode(true)
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            // The brand logo links here.
            ->homeUrl(fn (): string => Dashboard::getUrl())
            // The way back to the student app (it has an "Admin panel" link to return here):
            // a button in the top bar, and an entry in the account menu.
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn (): string => view('filament.student-app-link')->render())
            ->userMenuItems([
                MenuItem::make()->label('Open the student app')->url('/dashboard')->icon('heroicon-o-academic-cap'),
            ])
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): string => view('filament.appearance-sync')->render())
            // The logo-gradient definitions the icons are stroked with (same as the student app).
            ->renderHook(PanelsRenderHook::BODY_START, fn (): string => view('partials.logo-gradient-defs')->render())
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => view('filament.admin-styles')->render())
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn (): string => view('filament.topbar-toggle')->render())
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => view('filament.appearance-switch')->render().view('filament.topbar-user-name')->render())
            // Row 2 of the top bar: Back, Home and the breadcrumb trail.
            ->renderHook(PanelsRenderHook::TOPBAR_AFTER, fn (): string => view('filament.admin-subbar')->render())
            // DataTables for the resource lists (App\Filament\Concerns\UsesYajraTable).
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => app(Vite::class)(['resources/js/admin-yajra.ts'])->toHtml())
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(fn (): string => 'Ctrl K')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // A "View as student" visit ends when the admin panel is opened (no 403 for the student).
                EndImpersonationInAdmin::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ], isPersistent: true);
    }
}
