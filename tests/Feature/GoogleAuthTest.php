<?php

use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Referrals;
use App\Services\SubscriptionService;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
    $this->plan = Qbank::where('slug', 'qbank-1')->firstOrFail()->plans()->where('duration_days', 90)->firstOrFail();
});

function fakeGoogle(string $email, bool $verified = true, string $id = 'g-123', string $name = 'Sara Khan'): void
{
    $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'name' => $name, 'email' => $email]);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($user);
    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
}

it('hides Continue with Google until the Google keys are set', function () {
    config(['services.google.client_id' => null]);
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('google', false));
    $this->get('/register')->assertInertia(fn (Assert $page) => $page->where('google', false));
    $this->get('/auth/google')->assertNotFound();
    $this->get('/auth/google/callback')->assertNotFound();

    config(['services.google.client_id' => 'test-id']);
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('google', true));
    $this->get('/register')->assertInertia(fn (Assert $page) => $page->where('google', true));

    // The button sends the visitor to Google, keeping the plan chosen on the sign-up page.
    $response = $this->get('/auth/google?plan='.$this->plan->id);
    expect($response->headers->get('Location'))->toStartWith('https://accounts.google.com/')
        ->toContain(urlencode(url('/auth/google/callback')));
    $response->assertSessionHas('google.plan', $this->plan->id);
});

it('makes a student account from a confirmed Google email and opens the checkout with the chosen plan', function () {
    $sender = tap(User::factory()->create())->assignRole('student');
    $code = app(Referrals::class)->codeFor($sender);
    $this->get('/register?ref='.$code)->assertOk();
    $this->withSession(['google.plan' => $this->plan->id]);
    fakeGoogle('sara@example.test');

    $this->get('/auth/google/callback')->assertRedirect(route('subscription.index', ['plan' => $this->plan->id]));

    $user = User::where('email', 'sara@example.test')->firstOrFail();
    expect($user->name)->toBe('Sara Khan')
        ->and($user->google_id)->toBe('g-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasRole('student'))->toBeTrue()
        ->and($user->referred_by_id)->toBe($sender->id);
    $this->assertAuthenticatedAs($user);
});

it('logs an existing student in by the same email, and a subscriber goes to the dashboard', function () {
    $student = tap(User::factory()->create(['email' => 'old@example.test']))->assignRole('student');
    $sub = Subscription::create(['user_id' => $student->id, 'qbank_id' => $this->plan->qbank_id, 'plan_id' => $this->plan->id,
        'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    app(SubscriptionService::class)->activate($sub, null);
    fakeGoogle('OLD@example.test', id: 'g-old');

    $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($student);
    expect($student->refresh()->google_id)->toBe('g-old')->and(User::count())->toBe(1);
});

it('refuses an unconfirmed Google email and staff accounts', function () {
    fakeGoogle('new@example.test', verified: false);
    $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    expect(User::where('email', 'new@example.test')->exists())->toBeFalse();
    $this->assertGuest();

    tap(User::factory()->create(['email' => 'admin@example.test']))->assignRole('admin');
    fakeGoogle('admin@example.test', id: 'g-admin');
    $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});
