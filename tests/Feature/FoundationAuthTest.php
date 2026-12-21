<?php

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

it('registers students without a verification email: it comes after the payment', function () {
    Notification::fake();
    $this->seed([ExamSeeder::class, PlanSeeder::class]);
    $this->post('/register', ['immediate_access' => true,
        'name' => 'New Student', 'email' => 'new@example.test',
        'password' => 'secure-password', 'password_confirmation' => 'secure-password',
        'role' => 'admin', 'plan_id' => Plan::value('id'), 'payment_reference' => 'TXN-7',
    ])->assertRedirect('/subscription');
    $user = User::where('email', 'new@example.test')->firstOrFail();
    expect($user->hasRole('student'))->toBeTrue()->and($user->hasRole('admin'))->toBeFalse();
    Notification::assertNotSentTo($user, VerifyEmail::class);
    $this->get('/dashboard')->assertRedirect('/verify-email');
    // Nothing to confirm before a package: the verify page and its "send again" lead to the payment page.
    $this->get('/verify-email')->assertRedirect('/subscription');
    $this->post('/email/verification-notification')->assertRedirect('/subscription');
    Notification::assertNotSentTo($user, VerifyEmail::class);

    // The payment is confirmed: now the confirmation link is sent, and the verify page shows.
    $subscription = Subscription::where('user_id', $user->id)->firstOrFail();
    app(SubscriptionService::class)->activate($subscription, null, 30);
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get('/verify-email')->assertOk();
});

it('blocks login after five failed attempts for the same email and IP', function () {
    $user = User::factory()->create();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
    }
    $key = strtolower($user->email).'|127.0.0.1';
    expect(RateLimiter::tooManyAttempts($key, 5))->toBeTrue();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    RateLimiter::clear($key);
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/subscription');
    $this->assertAuthenticatedAs($user);
});
