<?php

use App\Filament\Resources\SeasonalThemeResource\Pages\ManageSeasonalThemes;
use App\Models\SeasonalTheme;
use App\Models\User;
use App\Support\SeasonalThemes;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

afterEach(fn () => Carbon::setTestNow());

function seasonOn(string $date): ?string
{
    SeasonalThemes::forget();

    return SeasonalThemes::current(Carbon::parse($date.' 12:00', 'Europe/London'))['theme'] ?? null;
}

it('follows the starting calendar on its own: every season, with Christmas, New Year, Ramadan and Eid on top', function () {
    expect(SeasonalTheme::count())->toBe(13)
        ->and(seasonOn('2026-12-17'))->toBe('autumn')
        ->and(seasonOn('2026-12-18'))->toBe('winter')
        ->and(seasonOn('2026-12-25'))->toBe('christmas')
        ->and(seasonOn('2026-12-28'))->toBe('winter')
        ->and(seasonOn('2026-12-31'))->toBe('new-year')
        ->and(seasonOn('2027-01-02'))->toBe('new-year')
        ->and(seasonOn('2027-01-10'))->toBe('winter')
        // Every season has its look (2026-12-21); Ramadan is a two-day greeting on top of it.
        ->and(seasonOn('2027-01-11'))->toBe('winter')
        ->and(seasonOn('2027-02-08'))->toBe('ramadan')
        ->and(seasonOn('2027-02-09'))->toBe('ramadan')
        ->and(seasonOn('2027-02-10'))->toBe('winter')
        ->and(seasonOn('2027-03-10'))->toBe('eid')
        ->and(seasonOn('2027-03-13'))->toBe('winter')
        ->and(seasonOn('2027-03-20'))->toBe('spring')
        ->and(seasonOn('2027-07-15'))->toBe('summer')
        ->and(seasonOn('2027-10-15'))->toBe('autumn')
        ->and(seasonOn('2027-05-17'))->toBe('eid')
        ->and(seasonOn('2027-05-19'))->toBe('spring')
        ->and(seasonOn('2027-12-01'))->toBe('autumn')
        // Yearly lines come back the next year.
        ->and(seasonOn('2027-12-20'))->toBe('winter')
        ->and(seasonOn('2027-12-26'))->toBe('christmas')
        ->and(seasonOn('2028-01-01'))->toBe('new-year');

    SeasonalThemes::forget();
    expect(SeasonalThemes::current(Carbon::parse('2026-12-31 12:00', 'Europe/London'))['year'])->toBe(2027);
});

it('leaves out lines that are off, and everything with SEASONAL_THEMES off', function () {
    SeasonalTheme::where('theme', 'christmas')->update(['is_active' => false]);
    expect(seasonOn('2026-12-25'))->toBe('winter');

    config(['student.seasonal_themes' => false]);
    expect(seasonOn('2026-12-18'))->toBeNull();
});

it('picks up an edit at once', function () {
    expect(seasonOn('2027-04-10'))->toBe('spring');
    SeasonalTheme::create(['name' => 'Spring test', 'theme' => 'ramadan', 'starts_on' => '2027-04-01', 'ends_on' => '2027-04-30', 'repeats_yearly' => false, 'is_active' => true]);
    expect(SeasonalThemes::current(Carbon::parse('2027-04-10 12:00', 'Europe/London'))['name'])->toBe('Spring test');
});

it('shares the season with the public pages and turns it off on the demo practice screen', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-31 12:00', 'Europe/London'));
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('season.theme', 'new-year')->where('season.year', 2027));
    expect(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))->toContain('<SeasonalTheme v-if="seasonal" :demo-href="demoHref" />')
        ->and(file_get_contents(resource_path('js/pages/ExamDemo.vue')))->toContain(':seasonal="false"');
});

it('lets admins manage the calendar and keeps students out', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/admin/seasonal-themes')->assertOk()->assertSee('Seasonal themes');
    // The rows load too (a toggle column cannot render in the Yajra table: 500 on live, 2026-12-18).
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(yajraHtml(ManageSeasonalThemes::class))->toContain('Christmas');
    // Editable columns (toggle, select, input, checkbox) need the Livewire table around them, which the
    // Yajra rows do not have: no admin list may use one.
    foreach (glob(app_path('Filament/Resources/*.php')) as $file) {
        expect(file_get_contents($file))->not->toMatch('/(Toggle|Select|TextInput|Checkbox)Column::make/', basename($file));
    }

    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->get('/admin/seasonal-themes')->assertForbidden();
});

it('gives every theme a strip, with the admin\'s own message when one is written', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 12:00', 'Europe/London'));
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('season.theme', 'winter')->where('season.message', null));

    SeasonalTheme::where('theme', 'winter')->firstOrFail()->update(['message' => '  Keep going, exam day is closer than you think.  ']);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('season.message', 'Keep going, exam day is closer than you think.'));

    $strip = file_get_contents(resource_path('js/components/landing/SeasonalTheme.vue'));
    foreach (['Winter revision season', 'Merry Christmas', 'Happy New Year', 'Ramadan Mubarak', 'Eid Mubarak', 'Start free demo'] as $text) {
        expect($strip)->toContain($text);
    }
    expect($strip)->not->toContain('% off')->not->toContain('£');
});

it('gives every theme its own strip and colours in the browser', function () {
    $vue = (string) file_get_contents(resource_path('js/components/landing/SeasonalTheme.vue'));
    $types = (string) file_get_contents(resource_path('js/types/index.ts'));
    foreach (array_keys(SeasonalTheme::THEMES) as $theme) {
        expect($vue)->toMatch('/\n    '.preg_quote(str_contains($theme, '-') ? "'{$theme}'" : $theme, '/').': \{/')
            ->and($types)->toContain("'{$theme}'");
    }
    // Calm since the audit (2026-12-31): only the closable strip, nothing floating over the content.
    expect($vue)->toContain('mw-season-strip')->toContain('Close the seasonal greeting')
        ->not->toContain('mw-season-layer')->not->toContain('mw-firework')->not->toContain('mw-sleigh')->not->toContain('mw-bulb');
});

it('has an admin On/Off switch that hides every theme and brings the same calendar back', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $lines = SeasonalTheme::count();
    expect(seasonOn('2026-12-25'))->toBe('christmas');

    Livewire::test(ManageSeasonalThemes::class)->assertActionHasLabel('toggleSeasonalThemes', 'Seasonal themes: ON')->callAction('toggleSeasonalThemes');
    expect(SeasonalThemes::enabled())->toBeFalse()->and(seasonOn('2026-12-25'))->toBeNull()->and(SeasonalTheme::count())->toBe($lines);
    Livewire::test(ManageSeasonalThemes::class)->assertActionHasLabel('toggleSeasonalThemes', 'Seasonal themes: OFF')->assertSee('Seasonal themes are OFF');

    Livewire::test(ManageSeasonalThemes::class)->callAction('toggleSeasonalThemes');
    expect(SeasonalThemes::enabled())->toBeTrue()->and(seasonOn('2026-12-25'))->toBe('christmas');
});
