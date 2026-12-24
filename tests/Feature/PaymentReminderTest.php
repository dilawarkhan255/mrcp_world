<?php

use App\Mail\PaymentReminder;
use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymentReminders;
use App\Services\SubscriptionService;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->qbank1 = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $this->plan1 = $this->qbank1->plans()->where('duration_days', 90)->firstOrFail();
    $this->student = fn (string $created): User => tap(User::factory()->create(['created_at' => now()->sub($created)]))->assignRole('student');
});

it('emails a student who has not paid a day after sign-up, then once more, and never a third time', function () {
    Mail::fake();
    $user = ($this->student)('25 hours');
    ($this->student)('3 hours'); // too new

    expect(app(PaymentReminders::class)->send())->toBe(1);
    Mail::assertQueued(PaymentReminder::class, fn (PaymentReminder $mail): bool => $mail->hasTo($user->email) && $mail->number === 1);
    expect($user->refresh()->payment_reminders_sent)->toBe(1);

    // The next day: not yet (the last one comes four days after sign-up and two after the first).
    expect(app(PaymentReminders::class)->send())->toBe(0);

    // Four days on: the last one for this student (and the first for the newer account).
    $this->travel(4)->days();
    expect(app(PaymentReminders::class)->send())->toBe(2);
    Mail::assertQueued(PaymentReminder::class, fn (PaymentReminder $mail): bool => $mail->hasTo($user->email) && $mail->number === 2);

    $this->travel(5)->days();
    expect(app(PaymentReminders::class)->send())->toBe(1); // the newer account's last one
    expect(app(PaymentReminders::class)->send())->toBe(0);
    expect(Mail::queued(PaymentReminder::class, fn (PaymentReminder $mail): bool => $mail->hasTo($user->email)))->toHaveCount(2);
});

it('leaves out subscribers, waiting manual requests, staff, old accounts and students who stopped the reminders', function () {
    Mail::fake();
    $paid = ($this->student)('2 days');
    $sub = Subscription::create(['user_id' => $paid->id, 'qbank_id' => $this->qbank1->id, 'plan_id' => $this->plan1->id,
        'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    app(SubscriptionService::class)->activate($sub, null);
    $waiting = ($this->student)('2 days');
    Subscription::create(['user_id' => $waiting->id, 'qbank_id' => $this->qbank1->id, 'plan_id' => $this->plan1->id,
        'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    tap(User::factory()->create(['created_at' => now()->subDays(2)]))->assignRole('admin');
    ($this->student)('20 days');
    ($this->student)('2 days')->forceFill(['reminders_off_at' => now()])->save();
    Mail::fake(); // forget the welcome email of the activation

    expect(app(PaymentReminders::class)->send())->toBe(0);
    Mail::assertNothingQueued();

    // A card checkout that was left unfinished still gets the reminder.
    $left = ($this->student)('2 days');
    Subscription::create(['user_id' => $left->id, 'qbank_id' => $this->qbank1->id, 'plan_id' => $this->plan1->id,
        'status' => Subscription::STATUS_CHECKOUT, 'amount' => '8.00', 'currency' => 'GBP']);
    expect(app(PaymentReminders::class)->send())->toBe(1);
});

it('writes the email with real prices, help for a card that did not work and a link that stops the reminders', function () {
    $user = ($this->student)('2 days');
    $user->forceFill(['name' => 'Dr Sara Khan'])->save();

    $mail = new PaymentReminder($user, 1);
    $html = $mail->render();
    expect($mail->envelope()->subject)->toContain('one step left')
        ->and($html)->toContain('Hi Sara, one step left')
        ->toContain('MRCPWorld 1 Qbank: from £8 for 3 months')
        ->toContain(url('/subscription'))
        ->toContain(url('/secure-payment'))
        ->toContain('Stop these reminders')
        ->and((new PaymentReminder($user, 2))->render())->toContain('This is our last reminder');

    // The stop link needs its signature, and then turns the reminders off.
    $this->get('/reminders/stop/'.$user->id)->assertForbidden();
    $this->get(URL::signedRoute('reminders.stop', ['user' => $user->id]))->assertOk()->assertSee('Reminders stopped');
    expect($user->refresh()->reminders_off_at)->not->toBeNull();
});

it('sends the reminders from the daily subscriptions:remind command', function () {
    Mail::fake();
    ($this->student)('30 hours');

    $this->artisan('subscriptions:remind')->expectsOutputToContain('Sent 1 payment reminders.')->assertSuccessful();
    Mail::assertQueued(PaymentReminder::class, 1);
});
