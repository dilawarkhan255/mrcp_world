<?php

use App\Filament\Pages\Visitors;
use App\Models\Plan;
use App\Models\SiteVisit;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\VisitorCountry;
use App\Support\VisitSource;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    $this->seed([RoleSeeder::class, ExamSeeder::class, PlanSeeder::class]);
    VisitorCountry::fake(fn (?string $ip): ?string => ['81.2.69.142' => 'GB', '39.32.0.1' => 'PK'][$ip] ?? null);
});

afterEach(fn () => VisitorCountry::fake(null));

function visit(string $url, string $ip, string $agent = BROWSER, array $headers = [])
{
    // Each visitor has a browser (a session) of their own; the same visitor is still counted once a day.
    test()->flushSession();

    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->withHeaders(['User-Agent' => $agent, ...$headers])->get($url);
}

it('counts a visitor once a day with country, source, first page and device, and never stores the IP address', function () {
    visit('/about', '81.2.69.142', BROWSER, ['Referer' => 'https://www.google.co.uk/'])->assertOk();
    visit('/contact', '81.2.69.142')->assertOk();
    visit('/mrcp-part-1?utm_source=whatsapp&utm_campaign=group-dec', '39.32.0.1', PHONE);

    expect(SiteVisit::count())->toBe(2);
    $uk = SiteVisit::where('country', 'GB')->sole();
    expect($uk->source)->toBe('Google')->and($uk->referrer_host)->toBe('google.co.uk')
        ->and($uk->landing_path)->toBe('/about')->and($uk->device)->toBe('computer');
    $pk = SiteVisit::where('country', 'PK')->sole();
    expect($pk->source)->toBe('WhatsApp')->and($pk->utm_campaign)->toBe('group-dec')->and($pk->device)->toBe('phone');

    // No column holds an IP address, and the visitor code is not the address.
    expect(Schema::getColumnListing('site_visits'))->not->toContain('ip')->not->toContain('ip_address');
    foreach (SiteVisit::all() as $row) {
        expect(json_encode($row->getAttributes()))->not->toContain('81.2.69')->not->toContain('39.32');
    }
});

it('does not count bots, staff, the admin panel, background requests or View as student', function () {
    visit('/about', '81.2.69.142', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
    visit('/about', '81.2.69.142', '');
    test()->withServerVariables(['REMOTE_ADDR' => '81.2.69.142'])->withHeaders(['User-Agent' => BROWSER])->getJson('/llms.txt');
    visit('/admin/login', '81.2.69.142');
    visit('/up', '81.2.69.142');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
    visit('/about', '39.32.0.1');
    expect(SiteVisit::count())->toBe(0);

    $student = User::factory()->create();
    $student->assignRole('student');
    $this->get(Impersonation::startUrl($admin, $student));
    $this->withServerVariables(['REMOTE_ADDR' => '39.32.0.1'])->withHeaders(['User-Agent' => BROWSER])->get('/about')->assertOk();
    expect(SiteVisit::count())->toBe(0);
});

it('names the sources an admin knows', function () {
    expect(VisitSource::from('https://www.google.com/search?q=mrcp', null, 'mrcpworld.com')['source'])->toBe('Google')
        ->and(VisitSource::from('https://l.facebook.com/l.php', null, 'mrcpworld.com')['source'])->toBe('Facebook')
        ->and(VisitSource::from('https://mail.google.com/', null, 'mrcpworld.com')['source'])->toBe('Email')
        ->and(VisitSource::from('https://t.co/abc', null, 'mrcpworld.com')['source'])->toBe('X (Twitter)')
        ->and(VisitSource::from('https://chatgpt.com/', null, 'mrcpworld.com')['source'])->toBe('ChatGPT')
        ->and(VisitSource::from('https://www.mrcpworld.com/about', null, 'mrcpworld.com')['source'])->toBe('Direct')
        ->and(VisitSource::from(null, null, 'mrcpworld.com')['source'])->toBe('Direct')
        ->and(VisitSource::from(null, 'WhatsApp', 'mrcpworld.com')['source'])->toBe('WhatsApp')
        ->and(VisitSource::from('https://pastest.co.uk/forum', null, 'mrcpworld.com')['source'])->toBe('pastest.co.uk');
    // Without a database or for a private address, the country is unknown.
    VisitorCountry::fake(null);
    config(['visitors.geoip_databases' => [base_path('missing.mmdb')]]);
    expect(VisitorCountry::of('81.2.69.142'))->toBeNull()->and(VisitorCountry::of('192.168.1.5'))->toBeNull()
        ->and(VisitorCountry::name('GB'))->toBe('United Kingdom')->and(VisitorCountry::name(null))->toBe('Unknown');
});

it('keeps the country and source of the visit on the new account', function () {
    visit('/register', '39.32.0.1', BROWSER, ['Referer' => 'https://www.facebook.com/'])->assertOk();
    $plan = Plan::orderBy('sort_order')->firstOrFail();
    $this->withHeaders(['User-Agent' => BROWSER])->post('/register', ['immediate_access' => true,
        'name' => 'New Doctor', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $plan->id, 'payment_reference' => 'TXN-7',
    ])->assertRedirect();

    $user = User::where('email', 'new@example.com')->sole();
    expect($user->signup_country)->toBe('PK')->and($user->signup_source)->toBe('Facebook');
});

it('shows admins visits, sign-ups and subscribers by country and source', function () {
    visit('/about', '81.2.69.142', BROWSER, ['Referer' => 'https://www.google.com/']);
    visit('/about', '39.32.0.1', PHONE, ['Referer' => 'https://www.facebook.com/']);
    $student = User::factory()->create(['signup_country' => 'PK', 'signup_source' => 'Facebook']);
    $student->assignRole('student');
    $plan = Plan::orderBy('sort_order')->firstOrFail();
    Subscription::create(['user_id' => $student->id, 'qbank_id' => $plan->qbank_id, 'plan_id' => $plan->id, 'status' => Subscription::STATUS_ACTIVE,
        'amount' => 8, 'starts_at' => now(), 'ends_at' => now()->addMonths(3), 'activated_at' => now()]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/admin/visitors')->assertOk()->assertSee('Visitors');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $page = Livewire::test(Visitors::class)->assertSee('Pakistan')->assertSee('United Kingdom')->assertSee('Facebook')->assertSee('Google');

    expect($page->instance()->totals())->toMatchArray(['visits' => 2, 'signups' => 1, 'subscribers' => 1, 'conversion' => '50.0%']);
    $pakistan = collect($page->instance()->byCountry())->firstWhere('key', 'PK');
    expect($pakistan)->toMatchArray(['visits' => 1, 'signups' => 1, 'subscribers' => 1, 'conversion' => '100.0%']);
    expect(collect($page->instance()->byCountry())->firstWhere('key', 'GB'))->toMatchArray(['visits' => 1, 'subscribers' => 0]);

    $page->set('days', 7)->assertSee('Pakistan');

    $this->actingAs($student)->get('/admin/visitors')->assertForbidden();
});

it('deletes visit records after 13 months', function () {
    SiteVisit::create(['visited_on' => now()->subMonths(14)->toDateString(), 'visitor' => str_repeat('a', 20), 'source' => 'Direct', 'landing_path' => '/', 'device' => 'computer']);
    SiteVisit::create(['visited_on' => now()->subMonths(2)->toDateString(), 'visitor' => str_repeat('b', 20), 'source' => 'Direct', 'landing_path' => '/', 'device' => 'computer']);

    $this->artisan('stats:refresh')->assertSuccessful();
    expect(SiteVisit::pluck('visitor')->all())->toBe([str_repeat('b', 20)]);
});
