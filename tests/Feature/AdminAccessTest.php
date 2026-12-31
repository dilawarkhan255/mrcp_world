<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Filament\Widgets\AnswerTrendChart;
use App\Filament\Widgets\ContentStatsWidget;
use App\Filament\Widgets\ContentWorkflow;
use App\Filament\Widgets\DashboardHero;
use App\Filament\Widgets\LatestFeedbackWidget;
use App\Filament\Widgets\LatestImportsWidget;
use App\Filament\Widgets\PaymentsOverview;
use App\Filament\Widgets\QuestionsByExamChart;
use App\Livewire\SeasonalSwitch;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Feedback;
use App\Models\Question;
use App\Models\User;
use App\Support\SeasonalThemes;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
    $this->student = User::factory()->create();
    $this->student->assignRole('student');
});

it('keeps the user list for administrators only', function () {
    $this->actingAs($this->editor)->get('/admin/users')->assertForbidden();
    $this->actingAs($this->student)->get('/admin/users')->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/users')->assertOk();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(collect(yajraRows(ManageUsers::class))->pluck('_key')->sort()->values()->all())
        ->toBe(collect([$this->admin, $this->editor, $this->student])->map(fn (User $user): string => (string) $user->id)->sort()->values()->all());
});

it('masks the email address of a student for a panel user without the manage permission', function () {
    User::factory()->create(['email' => 'student@example.test']);
    $this->editor->givePermissionTo('billing.users.view');
    $this->actingAs($this->editor);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(yajraHtml(ManageUsers::class))->toContain('st***@example.test')->not->toContain('student@example.test');
});

it('searches the users on the server', function () {
    $findable = User::factory()->create(['name' => 'Findable Student', 'email' => 'findable@example.test']);
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(collect(yajraRows(ManageUsers::class, ['search' => 'Findable']))->pluck('_key')->all())->toBe([(string) $findable->id]);
});

it('renders the admin dashboard with the content stats widget', function () {
    $this->actingAs($this->admin);

    Livewire::test(Dashboard::class)->assertSuccessful();
});

it('renders every dashboard widget for an admin with real data', function () {
    $exam = Exam::factory()->create();
    $category = Category::create(['exam_id' => $exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    Question::create(['exam_id' => $exam->id, 'category_id' => $category->id, 'code' => 'Q1', 'body' => 'Body', 'options' => ['A' => 'a', 'B' => 'b'], 'correct_option' => 'A', 'is_published' => true]);
    Feedback::create(['user_id' => $this->student->id, 'exam_id' => $exam->id, 'type' => Feedback::TYPE_BUG, 'message' => 'Something is broken here', 'status' => Feedback::STATUS_NEW]);
    $this->actingAs($this->admin);

    // One row under the welcome card, without the card's own figures (published, drafts, flags, students, subscriptions, feedback).
    Livewire::test(ContentStatsWidget::class)->assertSee('Questions')->assertSee('Past papers')->assertSee('New students')->assertSee('Answers submitted')
        ->assertDontSee('Published')->assertDontSee('Drafts')->assertDontSee('Flagged for review')->assertDontSee('Active subscriptions')->assertDontSee('Open feedback');
    Livewire::test(AnswerTrendChart::class)->assertSuccessful();
    Livewire::test(QuestionsByExamChart::class)->assertSuccessful();
    Livewire::test(LatestImportsWidget::class)->assertSee('No uploads yet');
    Livewire::test(LatestFeedbackWidget::class)->assertSee('Something is broken');
    Livewire::test(ContentWorkflow::class)->assertSee('Publishing workflow');
    $this->get('/admin')->assertOk()->assertSeeLivewire(ContentStatsWidget::class)->assertSeeLivewire(LatestFeedbackWidget::class);
});

it('opens the dashboard with a greeting, real figures and only the work that waits', function () {
    $exam = Exam::factory()->create();
    $category = Category::factory()->create(['exam_id' => $exam->id]);
    foreach (['Q1', 'Q2'] as $code) {
        Question::create(['exam_id' => $exam->id, 'category_id' => $category->id, 'code' => $code, 'body' => 'Body', 'options' => ['A' => 'a', 'B' => 'b'], 'correct_option' => 'A', 'is_published' => true]);
    }
    // Live MCQs flagged afterwards stay live (a flagged MCQ is never newly published).
    Question::query()->update(['needs_review' => true]);
    $this->actingAs($this->admin);

    Livewire::test(DashboardHero::class)
        ->assertSee('Good ')->assertSee('MCQs live')->assertSee('Active subscriptions')->assertSee('end within 14 days')
        ->assertSee('Needs attention')->assertSee('MCQs flagged for review')
        ->assertDontSee('drafts to finish')->assertSee('New MCQ')->assertDontSee('Bulk upload');
    $this->get('/admin')->assertOk()->assertSeeLivewire(DashboardHero::class);

    Question::query()->update(['needs_review' => false]);
    Livewire::test(DashboardHero::class)->assertDontSee('Needs attention')->assertSee('All caught up');

    // An editor sees the content figures but not students or billing.
    $this->actingAs($this->editor);
    Livewire::test(DashboardHero::class)->assertSee('MCQs live')->assertDontSee('Active subscriptions')->assertDontSee('Answers today');
});

it('hides student and billing figures from editors on the dashboard', function () {
    $this->actingAs($this->editor);

    expect(AnswerTrendChart::canView())->toBeFalse()
        ->and(LatestImportsWidget::canView())->toBeTrue();
    $this->get('/admin')->assertOk()->assertSeeLivewire(ContentStatsWidget::class);
    Livewire::test(ContentStatsWidget::class)->assertSee('Questions')->assertDontSee('New students')->assertDontSee('Answers submitted');
});

it('shows the privacy notice to the panel staff and hides it from students', function () {
    $this->actingAs($this->editor)->get('/admin/privacy')->assertOk()->assertSee('Privacy');
    $this->actingAs($this->admin)->get('/admin/privacy')->assertOk();
    $this->actingAs($this->student)->get('/admin/privacy')->assertForbidden();
});

it('publishes the privacy notice on the public site', function () {
    $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Legal/Privacy')
        ->has('sections', 16)
        ->where('sections.0.title', 'Who is responsible')
        ->where('sections.1.title', 'What we store')
    );
});

it('gives an editor the content permissions and keeps the billing permissions for an admin', function () {
    expect($this->editor->can('content.questions.create'))->toBeTrue()
        ->and($this->editor->can('content.questions.publish'))->toBeFalse()
        ->and($this->editor->can('billing.users.view'))->toBeFalse()
        ->and($this->admin->can('content.questions.publish'))->toBeTrue()
        ->and($this->admin->can('billing.users.manage'))->toBeTrue();
});

it('shows the Day / Dark switch in the admin sidebar, synced with the student app', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee('mw-appearance', false)
        ->assertSee("localStorage.setItem('appearance', value)", false)
        ->assertSee("localStorage.getItem('appearance')", false);
    expect(file_get_contents(resource_path('js/composables/useAppearance.ts')))->toContain("localStorage.setItem('theme', value)");
});

it('links from the admin panel to the student app', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Student app')->assertSee('/dashboard', false);
    // An admin can open the student app; content staff need no subscription (see SubscriptionAccessTest).
    $this->get('/dashboard')->assertOk();
});

it('uses the same trimmed, transparent logo and favicon as the student app', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee('brand/mrcp-world-logo.trim.png', false)
        ->assertSee('brand/mrcp-world-mark.trim.png', false);
    expect(file_get_contents(resource_path('js/components/AppSidebar.vue')))->toContain('/brand/mrcp-world-logo.trim.png');
});

it('shows table row actions as icon buttons with their name as a tooltip', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $edit = EditAction::make();
    $delete = DeleteAction::make();

    expect($edit->isIconButton())->toBeTrue()
        ->and($edit->getIcon())->toBe('heroicon-m-pencil-square')
        ->and($edit->getTooltip())->toBe($edit->getLabel())
        ->and($delete->isIconButton())->toBeTrue()
        ->and($delete->getIcon())->toBe('heroicon-m-trash')
        ->and($delete->getTooltip())->toBe($delete->getLabel());
});

it('joins the admin top bar border with the logo row and scrolls only the menu', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertDontSee('.fi-topbar::after', false)
        ->assertSee('.fi-sidebar-header { position: relative; z-index: 10; flex-shrink: 0; }', false)
        ->assertSee('.fi-sidebar-nav { overscroll-behavior: contain;', false)
        // Row 2 of the top bar (Back, Home, trail) and the signed-in name next to the avatar.
        ->assertSee('class="mw-admin-subbar"', false)
        ->assertSee('class="mw-topbar-name"', false)
        ->assertSee($this->admin->name);
    $sidebar = file_get_contents(resource_path('js/components/AppSidebar.vue'));
    expect($sidebar)->toContain('mw-sidebar-scroll')->toContain('relative z-10 h-20 shrink-0')
        ->and(file_get_contents(resource_path('js/components/AppSidebarHeader.vue')))->not->toContain('brand-rainbow');
});

it('keeps the student top bar within the screen with a long subject name, and shows the open subject in the menu', function () {
    // Row 2: the trail takes only the space left and cuts a long name; row 1: the search takes the free
    // width and the cells on the right never shrink.
    $header = file_get_contents(resource_path('js/components/AppSidebarHeader.vue'));
    expect($header)->toContain('<ol class="flex min-w-0 flex-1 items-stretch">')
        ->toContain("index === trail.length - 1 ? 'flex min-w-0' : 'hidden shrink-0 whitespace-nowrap sm:flex'")
        ->toContain('<span class="block truncate">{{ item.title }}</span>')
        ->toContain('class="mw-topbar-search flex min-w-0 flex-1 items-center')
        ->and(file_get_contents(resource_path('css/app.css')))->toContain(".mw-topbar-cell {\n    display: flex;\n    flex-shrink: 0;");
    // The menu scrolls to the open page's link (a subject far down the list).
    expect(file_get_contents(resource_path('js/components/AppSidebar.vue')))
        ->toContain("document.querySelector('[data-sidebar=content] [aria-current=page]')")
        ->toContain("scrollIntoView({ block: 'nearest' })");
});

it('lets the student app forget the full browser visit to the admin panel', function () {
    // Logging in as staff is an Inertia location visit to the plain HTML panel (tested above). Inertia's mark
    // of that visit stays in the tab; the next student page drops it before start-up, or a scroll while it
    // reloads itself throws "Cannot read properties of null (reading 'page')".
    expect(file_get_contents(resource_path('js/app.ts')))->toContain('forgetStaleLocationVisit();

createInertiaApp(')
        ->and(file_get_contents(resource_path('js/lib/location-visit.ts')))
        ->toContain("LOCATION_VISIT_KEY = 'inertiaLocationVisit'")
        ->toContain('if (!state?.page && window.sessionStorage.getItem(LOCATION_VISIT_KEY) !== null)');
});

it('never gives the admin main column a transform or a filled animation, so modals cover the whole screen and scroll', function () {
    // A transform or a filled animation on .fi-main made it the frame of the modals rendered inside it:
    // they opened in the main column under the sidebar and top bar, without scrolling (2026-12-21).
    $css = (string) file_get_contents(resource_path('views/filament/admin-styles.blade.php'));
    preg_match('/@keyframes mw-page-in \{(.*?)\}\s*\}/s', $css, $keyframes);
    preg_match('/\.fi-main \{ animation: ([^;]+);/', $css, $animation);
    expect($keyframes[1] ?? '')->not->toContain('transform')
        ->and($animation[1] ?? '')->not->toMatch('/\b(both|forwards)\b/');
});

it('switches the seasonal themes from the breadcrumb bar on every admin page, with one short alert for the new state', function () {
    $this->actingAs($this->admin);
    expect(SeasonalThemes::switchedOn())->toBeTrue();
    $this->get('/admin')->assertOk()->assertSeeLivewire(SeasonalSwitch::class);

    Livewire::test(SeasonalSwitch::class)->assertSee('Turn off')->assertSee('aria-checked="true"', false)->assertSee('ON')
        ->call('toggle')
        ->assertNotified('Seasonal theme OFF')
        ->assertSee('Turn on')->assertSee('aria-checked="false"', false)->assertSee('OFF');
    expect(SeasonalThemes::switchedOn())->toBeFalse();

    Livewire::test(SeasonalSwitch::class)->call('toggle')->assertNotified('Seasonal theme ON');
    expect(SeasonalThemes::switchedOn())->toBeTrue();

    // One alert per click, saying the new state, gone after 2 seconds.
    session()->forget('filament.notifications');
    SeasonalThemes::toggle();
    $alerts = array_values((array) session('filament.notifications'));
    expect($alerts)->toHaveCount(1)->and($alerts[0]['title'])->toBe('Seasonal theme OFF')->and($alerts[0]['body'] ?? null)->toBeNull()->and($alerts[0]['duration'])->toBe(2000);
    SeasonalThemes::toggle();

    // Editors (no system.settings.manage) neither see nor use it.
    $this->actingAs($this->editor);
    $this->get('/admin')->assertOk()->assertDontSeeLivewire(SeasonalSwitch::class);
    Livewire::test(SeasonalSwitch::class)->call('toggle')->assertForbidden();
    expect(SeasonalThemes::switchedOn())->toBeTrue();
});

it('says on the Subscriptions page only what the dashboard and the webhook log do not', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($this->admin);

    // Running subscriptions are on the dashboard; the webhook's state has its own page.
    Livewire::test(PaymentsOverview::class)->assertSee('Waiting for activation')->assertSee('Card payments, last 30 days')
        ->assertDontSee('Access running now')->assertDontSee('Stripe webhook');
});
